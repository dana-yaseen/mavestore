"""
Build the upload package for free hosting (InfinityFree) from the local Studio site.

  python -I deploy/build_package.py <studio-site-dir> <database.sql> <out-dir>

To bring the store back from a panel backup, give the backup instead of the .sql (photos and
database then come from it, WordPress and the theme from the Studio site), then run upload.py:

  python -I deploy/build_package.py <studio-site-dir> <mave-backup-....zip> <out-dir>

Makes out-dir/part-NN.zip (each under 9 MB, the host's per-file limit) with WordPress,
WooCommerce, the MAVE theme and the photos, plus database.sql.gz. Studio's SQLite pieces
(db.php, mu-plugins, database/) and the local wp-config.php are left out.
No passwords go in here: upload.py asks for them when it runs.
"""
import gzip
import os
import sys
import zipfile

LIMIT = 8_500_000  # bytes per zip (compressed), below the host's 10 MB file limit

site, sql, out = (os.path.abspath(a) for a in sys.argv[1:4])
backup = zipfile.ZipFile(sql) if sql.endswith(".zip") else None
os.makedirs(out, exist_ok=True)
for f in os.listdir(out):
    if f.startswith("part-") or f == "database.sql.gz":
        os.remove(os.path.join(out, f))

SKIP_ROOT = {"wp-config.php", "wp-config-sample.php", "readme.html", "license.txt"}
KEEP_CONTENT = ["index.php", "languages", "plugins/woocommerce", "plugins/index.php", "themes/mave", "themes/index.php", "uploads"]


def files():
    for name in sorted(os.listdir(site)):
        p = os.path.join(site, name)
        if os.path.isfile(p) and name.endswith(".php") and name not in SKIP_ROOT:
            yield p
    for top in ("wp-admin", "wp-includes"):
        for root, _, fs in os.walk(os.path.join(site, top)):
            for f in sorted(fs):
                yield os.path.join(root, f)
    for keep in KEEP_CONTENT:
        if backup and keep == "uploads":
            continue
        p = os.path.join(site, "wp-content", keep)
        if os.path.isfile(p):
            yield p
        elif os.path.isdir(p):
            for root, _, fs in os.walk(p):
                for f in sorted(fs):
                    yield os.path.join(root, f)


def everything():
    for path in files():
        yield os.path.relpath(path, site).replace(os.sep, "/"), path
    for name in backup.namelist() if backup else ():
        if name.startswith("uploads/") and ".." not in name.split("/"):
            yield "wp-content/" + name, None


part, size, n, count = None, 0, 0, 0
for rel, path in everything():
    if part is None or size >= LIMIT:
        if part:
            part.close()
        n += 1
        part = zipfile.ZipFile(os.path.join(out, f"part-{n:02d}.zip"), "w", zipfile.ZIP_DEFLATED, compresslevel=9)
        size = 0
    if path:
        part.write(path, rel)
    else:
        part.writestr(rel, backup.read(rel[len("wp-content/"):]))
    size += part.getinfo(rel).compress_size + 100
    count += 1
part.close()

# Database: start clean on the server (rewrite rules rebuilt, no stale caches)
if backup:
    dump = gzip.decompress(backup.read("database.sql.gz"))
else:
    with open(sql, "rb") as src:
        dump = src.read()
dump += (
    b"\nDELETE FROM `wp_options` WHERE `option_name` IN ('rewrite_rules','mave_manage_rules')"
    b" OR `option_name` LIKE '\\_transient\\_%' OR `option_name` LIKE '\\_site\\_transient\\_%';\n"
)
with gzip.open(os.path.join(out, "database.sql.gz"), "wb", compresslevel=9) as dst:
    dst.write(dump)

for f in sorted(os.listdir(out)):
    print(f"{f}: {os.path.getsize(os.path.join(out, f)) / 1e6:.1f} MB")
print(f"{count} files in {n} parts")
