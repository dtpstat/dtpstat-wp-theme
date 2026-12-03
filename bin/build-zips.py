#!/usr/bin/env python3
"""Собрать ZIP темы и плагина для установки через админку WordPress.

    python3 bin/build-zips.py            # → dist/dtpstat-<версия>.zip, dist/dtpstat-fund-<версия>.zip

Внешний вид → Темы → Добавить → Загрузить тему: dist/dtpstat-*.zip
Плагины → Добавить новый → Загрузить плагин:     dist/dtpstat-fund-*.zip

Внутри архива — один каталог с именем темы/плагина (dtpstat/, dtpstat-fund/),
как этого ждёт установщик WordPress. Работает на Linux, macOS и Windows.
"""
import re
import sys
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DIST = ROOT / 'dist'
PACKAGES = [
    # (каталог-источник, имя каталога в архиве, файл с заголовком Version)
    (ROOT / 'theme/dtpstat', 'dtpstat', 'style.css'),
    (ROOT / 'plugins/dtpstat-fund', 'dtpstat-fund', 'dtpstat-fund.php'),
]
SKIP = {'.DS_Store', 'Thumbs.db', '.gitkeep'}


def version(source, header_file):
    match = re.search(r'^\s*\*?\s*Version:\s*(\S+)', (source / header_file).read_text(encoding='utf-8'), re.M)
    if not match:
        raise SystemExit(f'Нет заголовка Version в {source / header_file}')
    return match.group(1)


def build(source, name, header_file):
    ver = version(source, header_file)
    target = DIST / f'{name}-{ver}.zip'
    files = sorted(p for p in source.rglob('*') if p.is_file() and p.name not in SKIP)
    for path in files:
        if path.is_symlink():
            raise SystemExit(f'Символическая ссылка в пакете: {path}')
    with zipfile.ZipFile(target, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as archive:
        for path in files:
            archive.write(path, f'{name}/{path.relative_to(source).as_posix()}')
    print(f'{target.relative_to(ROOT)}  ({len(files)} файлов, {target.stat().st_size // 1024} КБ)')
    return target


def main():
    DIST.mkdir(exist_ok=True)
    for package in PACKAGES:
        build(*package)


if __name__ == '__main__':
    sys.exit(main())
