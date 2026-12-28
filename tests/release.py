"""Exercise the actual release archives with synthetic locations and isolated caches."""
import base64
import hashlib
import json
from html import unescape
from pathlib import Path
import re
import shutil
import socket
import subprocess
import tempfile
import time
from urllib.parse import urlencode, urlsplit
from urllib.request import urlopen
from urllib.error import HTTPError
import xml.etree.ElementTree as ET
import zipfile
import sys
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'scripts'))
from package import build, ROOT, SWITCH

count = 0


def check(ok, label):
    global count
    assert ok, label
    count += 1
    print('OK', label)


def hashes(folder):
    return {f.relative_to(folder).as_posix(): hashlib.sha256(f.read_bytes()).hexdigest()
            for f in folder.rglob('*') if f.is_file() and f.name != '.DS_Store'}


def get(path):
    with urlopen(origin + path, timeout=10) as response:
        return response.read(), response.headers


def feed(path):
    raw, headers = get(path)
    assert headers.get_content_type() == 'text/calendar' and b'BEGIN:VEVENT' in raw
    assert b'UID:' in raw and b'TRIGGER:-PT120M' in raw and b'TRIGGER:-PT30M' in raw
    return re.sub(rb'(?m)^DTSTAMP:[^\r\n]+', b'DTSTAMP:ignored', raw), headers['Content-Disposition']


def cases():
    for lang in 'de en es fr it pt pl nl ja'.split():
        q = urlencode(dict(lat=53.0793, lon=8.8017, lang=lang, tz='Europe/Berlin',
                           name='Bremen', months=2, rolling=1, reminder=30, prep=120, days='2,6'))
        token = base64.urlsafe_b64encode(q.encode()).decode().rstrip('=')
        for endpoint in ['lh-calendar.php', 'calendar.php']:
            if endpoint == 'calendar.php' and lang in ['pl','nl','ja']:
                continue
            yield '/' + endpoint + '?' + q
            yield '/' + endpoint + '/' + token + '/lighthours.ics'
        yield '/lh-calendar.php?feed=' + token
        if lang == 'de':
            yield '/calendar.ics?' + q


def install(bundle, dest):
    with zipfile.ZipFile(bundle) as archive:
        assert archive.testzip() is None
        names = archive.namelist()
        assert 'lib/config.php' not in names and not any(
            x.startswith(('cache/', '.git', 'tests/', 'docs/', 'scripts/'))
            or 'seed' in x or 'pageview' in x for x in names)
        archive.extractall(dest)
        return names


def run(dest, upgrade=None, from_v2=False):
    global origin
    stats = dest/'cache/stats'
    stats.mkdir(parents=True)
    (stats/'private-test.txt').write_text('fixture')
    router = dest/'test-router.php'
    router.write_text(r"""<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/calendar.ics') { require __DIR__.'/calendar.php'; return true; }
if (preg_match('~^/((?:lh-)?calendar\.php)(/[^/]+/lighthours\.ics)$~D', $path, $m)) {
    if ($m[1] === 'lh-calendar.php') $_SERVER['PATH_INFO'] = $m[2];
    else unset($_SERVER['PATH_INFO']);
    require __DIR__ . '/' . $m[1];
    return true;
}
return false;
""")
    with socket.socket() as sock:
        sock.bind(('127.0.0.1',0))
        address='127.0.0.1:'+str(sock.getsockname()[1])
    origin='http://'+address
    server=subprocess.Popen(['php','-d','opcache.enable_cli=0','-S',address,'-t',str(dest),str(router)],
                            stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    try:
        for i in range(60):
            try:
                get('/robots.php')
                break
            except OSError:
                time.sleep(.05)
        if upgrade:
            paths = list(cases()) if from_v2 else [p for p in cases() if p.startswith(('/calendar.php?', '/calendar.ics?'))]
            old = {p: feed(p) for p in paths}
            before = hashes(dest)
            names = install(upgrade, dest)
            if from_v2:
                check(all(p.startswith(('assets/lh-next/', 'lib/lh-next/', 'api/lh-'))
                          or p in ('guide.php', 'lh-calendar.php') for p in names),
                      'only application files in v2 upgrade')
                check({'api/lh-feed.php', 'lib/lh-next/Pageview.php', 'assets/lh-next/privacy.js'} <= set(names),
                      'subscription and privacy components included')
            else:
                check(names[-5:] == SWITCH and set(before).intersection(names) == set(SWITCH),
                      'only the five documented replacements')
            after = hashes(dest)
            check(all(after[p] == h for p,h in before.items() if p not in names),
                  'existing config, cache, legal pages, core and other files preserved')
            for path, data in old.items():
                check(feed(path) == data, 'existing feed unchanged incl. UIDs, times, alarms and filename')
        results = {p: feed(p) for p in cases()}
        for p, data in results.items():
            if '?' not in p or '?feed=' in p:
                continue
            endpoint, query = p.split('?')
            token = base64.urlsafe_b64encode(query.encode()).decode().rstrip('=')
            if endpoint == '/calendar.ics':
                check(data == results['/calendar.php?' + query], 'calendar.ics alias')
                continue
            check(data == results[endpoint + '/' + token + '/lighthours.ics'],
                  'path feed matches query including Google fallback')
            if endpoint == '/lh-calendar.php':
                check(data == results[endpoint + '?feed=' + token], 'new token matches query')
        print(len(results), 'calendar routes')
        for path in ['impressum.php','lh-datenschutz.php','datenschutz.php']:
            for lang in ['de','en']:
                body = get('/' + path + '?lang=' + lang)[0].decode()
                assert '<html lang="' + lang + '"' in body and origin in body
        for lang in 'de en es fr it pt pl nl ja'.split():
            query = urlencode(dict(lat=53, lon=9, days=7, lang=lang, tz='Europe/Berlin'))
            result = json.loads(get('/api/lh-planning.php?' + query)[0])
            assert len(result['days']) == 7
        home = get('/?lang=de')[0].decode()
        check('id="search-privacy"' in home and 'style.css?v=18' in home, 'updated planner')
        check('subscriptions.js' not in home and 'privacy.js' not in home, 'optional services disabled')
        check('lang="en"' in get('/?lang=xx')[0].decode(), 'English fallback')
        check(json.loads(get('/api/lh-deviation.php?lat=53&radius=150')[0])['radius_km']==150, 'radius')
        if not upgrade or from_v2:
            check(hashes(dest/'cache') == {'stats/private-test.txt': hashlib.sha256(b'fixture').hexdigest()},
                  'stats disabled by default')
        else:
            assert list(stats.glob('????-??-??.txt'))
        check((stats/'private-test.txt').read_text()=='fixture', 'private fixture unchanged')
        cache=hashes(dest/'cache')
        urls=ET.fromstring(get('/sitemap.php')[0])
        check(len(urls)==19,'19 sitemap entries')
        titles=set()
        for item in urls:
            loc=item.find('{*}loc').text
            assert loc.startswith(origin + '/')
            u=urlsplit(loc)
            body,h=get(u.path+'?'+u.query)
            html=body.decode()
            assert 'pageview.js' not in html and 'analyse.3pixelhoch' not in html
            assert 'Warning:' not in html and 'Fatal error' not in html
            title=unescape(re.search(r'<title>(.*?)</title>',html)[1])
            titles.add(title)
            canonical=urlsplit(unescape(re.search(r'rel="canonical" href="([^"]+)"',html)[1]))
            assert (canonical.path,canonical.query)==(u.path,u.query)
            img=urlsplit(re.search('property="og:image" content="([^"]+)"',html)[1])
            assert get(img.path)[0].startswith(b'\xff\xd8')
            alternate = item.find('{*}link[@hreflang="x-default"]').attrib['href']
            assert alternate.endswith('lang=en') and alternate == unescape(
                re.search(r'hreflang="x-default" href="([^"]+)"', html)[1])
            if u.path.endswith('guide.php'):
                assert 'connect-src \'none\'' in h['Content-Security-Policy'] and 'pageview.js' not in html
                assert html.count('<section>')==3 and '<time datetime="' in html and '#planner' in html
            else:
                meta=json.loads(re.search('type="application/ld\\+json">(.*?)</script>',html)[1])
                assert meta['isAccessibleForFree'] and meta['inLanguage']==u.query.split('=')[-1]
                assert html.count('href="guide.php?topic=')==5 and 'share.js?v=09' in html
            check(True, 'SEO, links and image '+u.query)
        check(len(titles)==19, 'unique page titles')
        try:
            get('/guide.php?topic=unknown')
            raise AssertionError('missing guide accepted')
        except HTTPError as err:
            check(err.code==404,'unknown guides return 404')
        if not upgrade:
            # Exercise the integration on loopback. The configured host cannot match this server.
            cfg = dest/'lib/config.php'
            cfg.write_text(cfg.read_text()
                .replace("LH_BASE_URL = ''", "LH_BASE_URL = 'https://planner.example'")
                .replace("LH_ANALYTICS_ENDPOINT = ''", "LH_ANALYTICS_ENDPOINT = 'https://analytics.example/api/track'")
                .replace("LH_ANALYTICS_SITE_ID = ''", "LH_ANALYTICS_SITE_ID = 'demo'"))
            for path in ['/?lang=de', '/guide.php?topic=outlook&lang=en', '/lh-datenschutz.php?lang=de']:
                html = get(path)[0].decode()
                check('privacy.js?v=2' in html and 'analytics.example' not in html
                      and ('id="privacy-choice"' in html) == path.startswith('/lh-datenschutz'),
                      'local privacy control without analytics endpoint in HTML')
        check(cache==hashes(dest/'cache'),'no statistics written by guide and page requests')
    finally:
        server.terminate()
        server.wait(timeout=5)

with tempfile.TemporaryDirectory(prefix='lh-release-') as tmp:
    work = Path(tmp)
    fresh, patch, update = build(work)
    site = work / 'clean'
    install(fresh, site)
    shutil.copyfile(site/'lib/config.example.php', site/'lib/config.php')
    run(site)
    previous = work / 'previous'
    baseline = work / 'baseline.zip'
    subprocess.run(['git', 'archive', '--format=zip', '-o', str(baseline),
                    'bc6d2bd3917071811ef6ce2701c6d12b34277045'], cwd=ROOT, check=True)
    with zipfile.ZipFile(baseline) as archive:
        archive.extractall(previous)
    run(previous, patch)
    v2 = work / 'v2'
    subprocess.run(['git', 'archive', '--format=zip', '-o', str(baseline), 'v2.0.0'], cwd=ROOT, check=True)
    with zipfile.ZipFile(baseline) as archive:
        archive.extractall(v2)
    shutil.copyfile(v2/'lib/config.example.php', v2/'lib/config.php')
    run(v2, update, from_v2=True)
print(count, 'release checks passed')
