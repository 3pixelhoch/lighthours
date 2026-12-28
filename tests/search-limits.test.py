"""Simulate two PHP workers against an isolated location service. No real searches."""
from pathlib import Path
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
import os, subprocess, threading, time, tempfile, shutil
root = Path(__file__).resolve().parents[1]
requests = []
entered, release = threading.Event(), threading.Event()

class Service(BaseHTTPRequestHandler):
    def log_message(self, *args):
        pass
    def do_GET(self):
        requests.append(time.monotonic())
        if len(requests) == 1:
            entered.set()
            release.wait(5)
        self.send_response(200)
        self.end_headers()
        self.wfile.write(b'[{"lat":"53","lon":"8","display_name":"Test","address":{"country_code":"de"}}]')

with tempfile.TemporaryDirectory() as tmp, ThreadingHTTPServer(('127.0.0.1',0),Service) as service:
    base = Path(tmp)
    cache = base/'cache'
    cache.mkdir()
    expired = cache/('v2_geo_'+'b'*40+'.json')
    sentinel = cache/'other.json'
    for f in (expired, sentinel):
        f.write_text('[]')
        os.utime(f,(1,1))
    for file in ['Cache.php','Geocoder.php','Timezone.php','bootstrap.php']:
        shutil.copyfile(root/'lib/lh-next/engine'/file, base/file)
    (base/'config.php').write_text(f"""<?php
    const LH_USER_AGENT='LightHours/Test';
    const LH_NOMINATIM_URL='http://127.0.0.1:{service.server_port}';
    const LH_CACHE_DIR=__DIR__.'/cache';
    const LH_CACHE_TTL=604800;
    """)
    threading.Thread(target=service.serve_forever,daemon=True).start()
    def worker(key):
        code=r"""require 'bootstrap.php';
        try { echo count(LightHours\Geocoder::search($argv[1])); }
        catch(RuntimeException $e){echo $e->getCode();}"""
        return subprocess.Popen(['php','-r',code,key],cwd=base,stdout=subprocess.PIPE)
    def read(w):
        result=w.communicate(timeout=6)[0]
        assert w.returncode==0
        return result
    try:
        first=worker('Alpha')
        assert entered.wait(4)
        assert read(worker('Beta'))==b'429'
        release.set()
        assert read(first)==b'1'
        assert read(worker('Alpha'))==b'1' and len(requests)==1
        assert read(worker('Beta'))==b'1' and len(requests)==2
        assert requests[1]-requests[0] >= 1
        assert not expired.exists() and sentinel.exists()
        print('Search passed: one shared slot, cache hit, rate limit, expired result removed, unrelated data preserved.')
    finally:
        release.set()
        service.shutdown()
