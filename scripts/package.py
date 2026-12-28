"""Build web-root bundles from allowlisted Git blobs, never a live site."""
from hashlib import sha256
from pathlib import Path
from subprocess import check_output
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo
import sys

ROOT = Path(__file__).resolve().parents[1]
SWITCH = ['calendar.php', 'datenschutz.php', 'impressum.php', 'sitemap.php', 'index.php']
PREFIX = ('assets/lh-next/', 'lib/lh-next/', 'api/lh-')
NEW = {'lh-calendar.php', 'lh-datenschutz.php', 'guide.php'}


def build(dest):
    dest.mkdir(parents=True, exist_ok=True)
    names = (ROOT / 'scripts/runtime.txt').read_text().splitlines()
    files = {}
    for path in names:
        if (path.startswith(('/', 'cache/', '.git')) or '..' in path.split('/')
                or path in files or path == 'lib/config.php' or 'seed' in path):
            raise ValueError(path)
        # Read the index, so local runtime files and unstaged edits stay out.
        files[path] = check_output(['git', 'show', ':' + path], cwd=ROOT)
    delta = [p for p in names if p.startswith(PREFIX) or p in NEW] + SWITCH
    changed = set(check_output(['git', 'diff', '--cached', '--name-only', 'v2.0.0', '--'],
                               cwd=ROOT, text=True).splitlines())
    update = [p for p in delta if p in changed and p not in SWITCH]
    sums = []
    packages = []
    for kind, selected in [('install', names), ('upgrade-from-1.2.0', delta),
                           ('upgrade-from-2.0.0', update)]:
        out = dest / ('lighthours-2.1.0-' + kind + '.zip')
        with ZipFile(out, 'w') as archive:
            for path in selected:
                entry = ZipInfo(path, (2026, 12, 28, 0, 0, 0))
                entry.external_attr = 0o100644 << 16
                archive.writestr(entry, files[path], compress_type=ZIP_DEFLATED)
        sums.append(sha256(out.read_bytes()).hexdigest() + '  ' + out.name)
        packages.append(out)
    (dest / 'SHA256SUMS').write_text('\n'.join(sums) + '\n')
    return packages


if __name__ == '__main__':
    for package in build(Path(sys.argv[1]) if len(sys.argv) > 1 else ROOT / 'dist'):
        print(package)
