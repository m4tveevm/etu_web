from pathlib import Path
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

root = Path(__file__).resolve().parents[2]
output = root / 'dist/php.zip'
output.parent.mkdir(exist_ok=True)
with ZipFile(output, 'w') as archive:
    for name in ('index.php', 'lab-08/index.php', 'lab-08/handler.php',
                 'lab-09/index.php', 'lab-09/handler.php', 'lab-09/topics.php'):
        source = root / ('services/php' if name == 'index.php' else '') / name
        archive.writestr(ZipInfo(name), source.read_bytes(), compress_type=ZIP_DEFLATED)
