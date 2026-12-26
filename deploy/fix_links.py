"""
Add WordPress's page-address rules (.htaccess) on the free host, so /shop/ etc. work.
  python -I deploy/fix_links.py --user if0_XXXX
Asks for the hosting password; never prints or saves it. Rules already in the file are kept.
"""
import argparse, ftplib, getpass, io, os, sys

def merged(old, rules):
    if "# BEGIN WordPress" in old and "RewriteRule . /index.php" in old:
        return None
    return (old.rstrip() + "\n\n" if old.strip() else "") + rules

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--user", required=True)
    ap.add_argument("--ftp-host", default="ftpupload.net")
    a = ap.parse_args()
    with open(os.path.join(os.path.dirname(os.path.abspath(__file__)), "htaccess.txt"), encoding="utf-8") as fh:
        rules = fh.read()
    pw = getpass.getpass("Hosting password (hidden while typing), then Enter: ").strip()
    try:
        ftp = ftplib.FTP_TLS(a.ftp_host, timeout=60); ftp.login(a.user, pw); ftp.prot_p()
    except ftplib.error_perm:
        sys.exit("Login refused: check the password and run again.")
    ftp.cwd("htdocs")
    names = [os.path.basename(n) for n in ftp.nlst("-a")]
    old = ""
    if ".htaccess" in names:
        buf = io.BytesIO(); ftp.retrbinary("RETR .htaccess", buf.write)
        old = buf.getvalue().decode("utf-8", "replace")
    new = merged(old, rules)
    if new is None:
        print("RESULT: rules were already there, nothing changed")
    else:
        ftp.storbinary("STOR .htaccess", io.BytesIO(new.encode("utf-8")))
        print("RESULT: .htaccess", "updated" if old else "added")
    left = [n for n in names if n.startswith(("part-", "mave-unpack-")) or n == "database.sql.gz"]
    print("INSTALLER LEFTOVERS:", len(left), "file(s)", [n[:12] for n in left])
    print("WORDPRESS FILES:", "yes" if "wp-load.php" in names else "NO")
    ftp.quit()

if __name__ == "__main__":
    main()
