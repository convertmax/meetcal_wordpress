"""Build an allowlisted, reproducible WordPress.org upload."""
from pathlib import Path
import re
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

root = Path(__file__).resolve().parents[1]
files = {}
for name in ('meetcal.php', 'uninstall.php', 'readme.txt', 'LICENSE.txt'):
    path = root / name
    if path.is_symlink() or not path.is_file():
        raise SystemExit(f'Expected a regular file: {name}')
    files[name] = path.read_bytes()
    if re.search(rb'-----BEGIN .*PRIVATE KEY|sk-(?:live|test)-|ghp_[a-zA-Z0-9]{30}|xox[bap]-', files[name]):
        raise SystemExit(f'Possible credential in {name}')

def header(name, label):
    match = re.search(r'^(?: \* )?' + label + r': (.+)$', files[name].decode(), re.M)
    if not match:
        raise SystemExit(f'Missing {label} in {name}')
    return match[1].strip()

for key in ('Version', 'Requires PHP', 'Requires at least', 'License'):
    if header('meetcal.php', key) != header('readme.txt', 'Stable tag' if key == 'Version' else key):
        raise SystemExit(f'Inconsistent {key}')
output = root / 'dist' / 'meetcal.zip'
output.parent.mkdir(exist_ok=True)
with ZipFile(output, 'w') as archive:
    for name, data in files.items():
        info = ZipInfo('meetcal/' + name)
        info.external_attr = 0o100644 << 16
        archive.writestr(info, data, ZIP_DEFLATED)
print(output)
