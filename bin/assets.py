"""Validate and package the WordPress.org SVN assets directory separately."""
from pathlib import Path
from struct import unpack
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED
import re

root = Path(__file__).resolve().parents[1]
readme = (root / 'readme.txt').read_text()
captions = readme.split('== Screenshots ==')[1].split('== Changelog ==')[0]
numbers = re.findall(r'^(\d+)\. .+', captions, re.M)
if numbers != [str(i) for i in range(1, len(numbers) + 1)] or not numbers:
    raise SystemExit('Number screenshots consecutively in readme.txt')
dimensions = {'banner-772x250.png': (772,250), 'banner-1544x500.png': (1544,500),
              'icon-128x128.png': (128,128), 'icon-256x256.png': (256,256)}
dimensions.update({f'screenshot-{i}.png': None for i in numbers})
assets = root / 'wporg-assets'
if set(dimensions) != {p.name for p in assets.glob('*.png')}:
    raise SystemExit('Listing images and screenshot captions do not match')
files = {}
for name, expected in dimensions.items():
    path = assets / name
    if path.is_symlink() or not path.is_file():
        raise SystemExit(f'Expected a regular file: {name}')
    data = path.read_bytes()
    size = unpack('>II', data[16:24])
    if not data.startswith(b'\x89PNG\r\n\x1a\n') or (expected and size != expected):
        raise SystemExit(f'Incorrect PNG dimensions or format: {name}')
    files[name] = data
    print(name, size)
output = root / 'dist' / 'meetcal-wporg-assets.zip'
output.parent.mkdir(exist_ok=True)
with ZipFile(output, 'w') as archive:
    for name, data in files.items():
        info = ZipInfo('assets/' + name)
        info.external_attr = 0o100644 << 16
        archive.writestr(info, data, ZIP_DEFLATED)
print(output)
