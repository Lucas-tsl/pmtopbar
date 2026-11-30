#!/usr/bin/env python3
"""Construit dist/pmtopbar-<version>.zip, installable depuis le back-office PrestaShop.

Le zip contient un seul dossier « pmtopbar/ » avec les fichiers du module
(sans docs/, bin/, dist/ ni fichiers git). La version est lue dans pmtopbar.php.
Usage : python3 bin/build.py
"""
import pathlib, re, sys, zipfile

ROOT = pathlib.Path(__file__).resolve().parent.parent
NAME = "pmtopbar"
EXCLUDE_DIRS = {"docs", "bin", "dist", "tests", ".git", ".github"}
EXCLUDE_FILES = {".gitignore", ".gitattributes", "config.xml"}

src = (ROOT / f"{NAME}.php").read_text(encoding="utf-8")
m = re.search(r"\$this->version\s*=\s*'([^']+)'", src)
if not m:
    sys.exit("version introuvable dans pmtopbar.php")
version = m.group(1)

dist = ROOT / "dist"
dist.mkdir(exist_ok=True)
out = dist / f"{NAME}-{version}.zip"
count = 0
with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as z:
    for path in sorted(ROOT.rglob("*")):
        rel = path.relative_to(ROOT)
        if rel.parts[0] in EXCLUDE_DIRS or path.name in EXCLUDE_FILES or path.name.startswith("config_"):
            continue
        if path.is_file():
            z.write(path, f"{NAME}/{rel.as_posix()}")
            count += 1
print(f"{out.relative_to(ROOT)} : {count} fichiers, version {version}")
