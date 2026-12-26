"""
Upload the MAVE store to the free host (InfinityFree) over FTP.

  python -I deploy/upload.py <package-dir> --user if0_XXXX --db-host sqlXXX.infinityfree.com --db-name if0_XXXX_mave --site mavestore.wuaze.com

It asks for the hosting account password (the same one is used for FTP and MySQL) and
never prints or saves it anywhere except the wp-config.php it uploads to the host.
Then it prints the one-time installer address to open in the browser.
"""
import argparse
import ftplib
import getpass
import io
import os
import secrets
import string
import sys

HERE = os.path.dirname(os.path.abspath(__file__))

ap = argparse.ArgumentParser()
ap.add_argument("package")
ap.add_argument("--user", required=True)
ap.add_argument("--db-host", required=True)
ap.add_argument("--db-name", required=True)
ap.add_argument("--site", required=True)
ap.add_argument("--ftp-host", default="ftpupload.net")
a = ap.parse_args()

print("MAVE — رفع المتجر")
password = getpass.getpass("اكتبي كلمة سر حساب الاستضافة (ما رح تبين وإنتِ بتكتبي) ثم Enter: ").strip()
if not password:
    sys.exit("ما انكتبت كلمة سر.")


def php_str(s):
    return "'" + s.replace("\\", "\\\\").replace("'", "\\'") + "'"


def salt():
    chars = string.ascii_letters + string.digits + "!@#$%^&*()-_[]{}<>~+=,.;:/?|"
    return "".join(secrets.choice(chars) for _ in range(64))


keys = ["AUTH_KEY", "SECURE_AUTH_KEY", "LOGGED_IN_KEY", "NONCE_KEY", "AUTH_SALT", "SECURE_AUTH_SALT", "LOGGED_IN_SALT", "NONCE_SALT"]
config = "<?php\n" + "".join(
    f"define( '{k}', {php_str(v)} );\n"
    for k, v in [("DB_NAME", a.db_name), ("DB_USER", a.user), ("DB_PASSWORD", password), ("DB_HOST", a.db_host),
                 ("DB_CHARSET", "utf8mb4"), ("DB_COLLATE", "")]
) + "".join(f"define( '{k}', {php_str(salt())} );\n" for k in keys) + """$table_prefix = 'wp_';
define( 'WP_DEBUG', false );
define( 'DISALLOW_FILE_EDIT', true );
define( 'WP_MEMORY_LIMIT', '256M' );
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
require_once ABSPATH . 'wp-settings.php';
"""

token = secrets.token_hex(12)
installer = f"mave-unpack-{token}.php"

print("عم يتصل بالاستضافة…")
try:
    ftp = ftplib.FTP_TLS(a.ftp_host, timeout=60)
    ftp.login(a.user, password)
    ftp.prot_p()
except ftplib.all_errors:
    ftp = ftplib.FTP(a.ftp_host, timeout=60)
    try:
        ftp.login(a.user, password)
    except ftplib.error_perm:
        sys.exit("كلمة السر أو اسم المستخدم غلط. جرّبي كمان مرة.")
ftp.cwd("htdocs")
for f in ("index2.html", "index.html"):
    try:
        ftp.delete(f)
    except ftplib.all_errors:
        pass

files = sorted(f for f in os.listdir(a.package) if f.startswith("part-")) + ["database.sql.gz"]
for i, f in enumerate(files, 1):
    print(f"[{i}/{len(files) + 2}] {f}…", flush=True)
    with open(os.path.join(a.package, f), "rb") as fh:
        ftp.storbinary(f"STOR {f}", fh, blocksize=256 * 1024)
print(f"[{len(files) + 1}/{len(files) + 2}] wp-config.php…")
ftp.storbinary("STOR wp-config.php", io.BytesIO(config.encode("utf-8")))
print(f"[{len(files) + 2}/{len(files) + 2}] أداة التركيب…")
with open(os.path.join(HERE, "unpack.php"), "rb") as fh:
    ftp.storbinary(f"STOR {installer}", fh)
with open(os.path.join(HERE, "htaccess.txt"), "rb") as fh:
    ftp.storbinary("STOR .htaccess", fh)  # page addresses such as /shop/
ftp.quit()
del password, config

print()
print("خلص الرفع ✓  افتحي هاد الرابط بالمتصفح، وخلّيه لحاله لحد ما يكتب «المتجر انتقل ✓»:")
print(f"  http://{a.site}/{installer}")
input("\nاضغطي Enter لتسكير هاي النافذة.")
