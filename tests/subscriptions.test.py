"""Install the actual ZIP in isolation and exercise both link roles and the 30-day counter."""
import datetime as dt
import json
import os
from pathlib import Path
import re
import secrets
import socket
import sqlite3
import subprocess
import tempfile
import time
from urllib.error import HTTPError
from urllib.request import Request, urlopen
import zipfile
from zoneinfo import ZoneInfo
import sys

root = Path(__file__).resolve().parents[1]
calls = 0


def http(path, status=200, data=None, origin=None, mime='application/json', method=None):
    global calls
    headers = {'Origin': origin or base, 'Content-Type': mime}
    raw = json.dumps(data).encode() if data is not None else None
    try:
        result = urlopen(Request(base + path, raw, headers, method=method), timeout=12)
    except HTTPError as err:
        result = err
    with result:
        body = result.read()
        assert result.status == status, (path.split('?')[0], result.status, status)
        if path.startswith('/api/lh-'):
            assert 'no-store' in result.headers['Cache-Control']
            assert 'Access-Control-Allow-Origin' not in result.headers
        calls += 1
        return body


def manage(action, key, status=200, **extra):
    return json.loads(http(api, status, dict(action=action, edit=key, **extra)))

def by_note(action, key, status=200, **extra):
    return json.loads(http(api, status, dict(action=action, note=key, **extra)))

def fetch_date():
    with sqlite3.connect(db) as conn:
        return conn.execute('select last_fetch_utc,revision,changed_utc from lh_subscriptions').fetchone()

def check_note(url, total, lang='de'):
    raw = http(url)
    assert all(len(line)<=75 for line in raw.split(b'\r\n'))
    body = raw.decode().replace('\r\n ', '')
    assert not any(key in body for key in (a, b, read, other))
    prefix = base + '/?lang=' + lang + '#note='
    tokens = re.findall(re.escape(prefix)+r'([a-f0-9]{64}\.[a-f0-9]{64})', body)
    assert len(tokens)==total and len(set(tokens))==1
    for event in body.split('BEGIN:VEVENT')[1:]:
        description, _, alarms = event.partition('BEGIN:VALARM')
        assert prefix in description.partition('DESCRIPTION:')[2] and '#note=' not in alarms
    return tokens[0]


def events(url):
    body = http(url).decode().replace('\r\n ', '')
    assert body.startswith('BEGIN:VCALENDAR') and body.endswith('END:VCALENDAR\r\n')
    assert all(key not in body for key in (a, b, read, other))
    blocks = re.findall(r'BEGIN:VEVENT\r\n(.*?)END:VEVENT', body, re.S)
    values = {re.search('UID:([^\r\n]+)', e)[1]: e for e in blocks}
    assert len(values) == len(blocks)
    return values


def stats():
    return set(line for f in (web/'cache/stats').glob('????-??-??.txt') for line in f.read_text().splitlines())


with tempfile.TemporaryDirectory(prefix='lh-edit-api-') as tmp:
    web = Path(tmp)/'www'
    db = Path(tmp)/'test.sqlite'
    sys.path.insert(0, str(root/'scripts'))
    from package import build
    with zipfile.ZipFile(build(Path(tmp))[0]) as archive:
        assert archive.testzip() is None
        assert not any('backend' in k or 'sqlite' in k or 'runtime/' in k for k in archive.namelist())
        archive.extractall(web)
    config = (web/'lib/config.example.php').read_text()
    (web/'lib/config.php').write_text(config.replace('const LH_STATS_ENABLED = false;', 'const LH_STATS_ENABLED = true;'))
    (web/'cache').mkdir()
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        addr = '127.0.0.1:' + str(sock.getsockname()[1])
    base = 'http://' + addr
    api = '/api/lh-subscriptions.php'
    feed = '/api/lh-feed.php?id='
    server = subprocess.Popen(['php','-S',addr,'-t',str(web)], env={**os.environ,'LH_SUBSCRIPTIONS_SQLITE':str(db)},
                              stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    try:
        for i in range(60):
            try:
                page = http('/?lang=de')
                break
            except OSError:
                time.sleep(.05)
        assert b'id="create-sub"' in page and b'api/lh-feed.php' in page and not db.exists()
        assert not (web/'backend').exists() and not (web/'lib/lh-next/local-backend.php').exists()
        http(api,405)
        http(api,403,{},origin='https://example.org')
        http(api,415,{},mime='text/plain')
        http(api,413,{'payload':'x'*5000})
        http(api,422,{'action':'foo'})
        a, b = secrets.token_hex(32), secrets.token_hex(32)
        today = dt.datetime.now(ZoneInfo('Europe/Berlin')).date()
        full = dict(name='Bremen', lat='53.07930',lon='8.80170',tz='Europe/Berlin',lang='de',
                    events='golden_morning,golden_evening,blue_morning,blue_evening',
                    reminder='30', prep='120', end=str(today+dt.timedelta(days=6)))
        for k,v in [('lat','91'),('lon',[]),('name','x\nUID:abc'),('name','x'*121),('tz','GMT+02'),('lang','xx'),
                    ('days','0,1'),('events',''),('events','blue_morning,blue_morning'),('events','golden'),
                    ('end',str(today)),('end','2027-02-31'),('end','9999-12-31'),('other','1'),('rolling','1'),
                    ('reminder','-20'),('prep','1'),('months','61')]:
            manage('create',a,422,settings={**full,k:v})
        assert not stats()
        first = manage('create',a,settings=full)
        assert not first['noteEnabled'] and fetch_date()[0] is None
        assert first==manage('create',a,settings=full) and first['revision']==1
        read = first['read']
        other = manage('create',b,settings=full)['read']
        assert len({read,other,a,b})==4 and not stats()
        assert first==manage('load',a)
        assert not any(v.encode() in db.read_bytes() for v in [read,other,a,b])
        manage('load',read,404)
        manage('save',read,404,settings=full,revision=1)
        manage('delete',read,404,revision=1)
        http(feed+a,404)
        http(feed+read+'&events=blue_morning',404)
        http(feed+read,405,method='POST')
        assert not http(feed+read,method='HEAD') and not stats()
        untouched = fetch_date()
        assert untouched[0] is None
        before = events(feed+read)
        assert all('#note=' not in event for event in before.values())
        assert fetch_date() == (dt.datetime.now(dt.timezone.utc).date().isoformat(), *untouched[1:])
        assert len(before)==28 and len(stats())==1
        gold = {**full,'events':'golden_morning,golden_evening'}
        manage('create',a,409,settings=gold)
        saved = manage('save',a,settings=gold,revision=1)
        assert saved['revision']==2 and saved['read']==read and saved==manage('load',a)
        after = events(feed+read)
        assert len(after)==14 and len(stats())==1
        strip = lambda e: re.sub(r'(DTSTAMP|SEQUENCE):[^\r\n]+', '', e)
        for uid,e in after.items():
            assert strip(e)==strip(before[uid]) and 'SEQUENCE:1' in e and 'Goldene Stunde' in e
            assert e.count('BEGIN:VALARM')==2
        assert set(events(feed+other))==set(before) and len(stats())==2
        manage('save',a,409,settings=full,revision=1)
        manage('delete',a,409,revision=1)
        assert len(events(feed+read))==14
        assert manage('save',a,settings=full,revision=2)['read']==read
        assert set(events(feed+read))==set(before)
        rolling = {**gold,'months':'1','rolling':'1','lang':'ja','days':'6,7','name':'Bremen · 朝'}
        del rolling['end']
        manage('save',a,settings=rolling,revision=3)
        changed = events(feed+read)
        assert changed and all('ゴールデンアワー' in e and 'Bremen · 朝' in e for e in changed.values())
        assert len(stats())==2
        assert manage('delete',a,revision=4)=={'deleted':True}
        manage('load',a,404)
        http(feed+read,404)
        assert len(events(feed+other))==28 and len(stats())==2
        with sqlite3.connect(db) as conn:
            assert conn.execute('select count(*) from lh_subscriptions').fetchone()[0]==1
            conn.execute('update lh_subscriptions set settings=?',(json.dumps({**full,'end':str(today-dt.timedelta(days=1))}),))
        assert not events(feed+other)
        manage('save',b,settings=full,revision=1)
        assert len(events(feed+other))==28
        manage('delete',b,revision=2)
        assert len(stats())==2
        owner = secrets.token_hex(32)
        manage('create',owner,422,includeNote='1',settings=full)
        opt = manage('create',owner,includeNote=True,settings=full)
        url = feed+opt['read']
        assert opt['noteEnabled'] and fetch_date()[0] is None
        token = check_note(url,28)
        assert opt==manage('create',owner,includeNote=True,settings=full)
        assert token==check_note(url,28)
        body = http(url).decode().replace('\r\n ','')
        assert owner not in body and opt['read'] not in body
        assert not any(key.encode() in db.read_bytes() for key in (owner,opt['read'],token.split('.')[1]))
        loaded=by_note('load',token)
        assert loaded['settings']==full and 'read' not in loaded and 'edit' not in loaded
        by_note('delete',token,404,revision=1)
        by_note('save',token,404,revision=1,includeNote=False,settings=gold)
        by_note('load',token[:-1]+('a' if token[-1]!='a' else 'b'),404)
        by_note('load',token,404,edit=owner)
        by_note('save',token,422,revision=1,settings={**gold,'_note':{}})
        by_note('save',token,409,revision=2,settings=gold)
        assert by_note('save',token,revision=1,settings=gold)['revision']==2
        assert check_note(url,14)==token
        manage('save',owner,revision=2,settings=gold,includeNote=False)
        by_note('load',token,404)
        assert b'#note=' not in http(url)
        manage('save',owner,revision=3,settings={**gold,'lang':'ja'},includeNote=True)
        new=check_note(url,14,'ja')
        assert new!=token and by_note('load',new)['revision']==4
        by_note('load',token,404)
        manage('delete',owner,revision=4)
        by_note('load',new,404)
        http(url,404)
        print(calls,'HTTP responses verified. 28 / 14 / 28 events, keys, validation, revisions, alarms, expiry, statistics, note access, revocation, fetch date and deletion passed.')
    finally:
        server.terminate()
        server.wait(timeout=5)
