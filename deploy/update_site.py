"""
Send the newest MAVE theme to the live store. Products, orders, photos and texts are never touched.

  python -I deploy/update_site.py --user if0_XXXX --site mavestore.wuaze.com

Asks for the hosting password (hidden); never prints or saves it. Can also open a one-time
page to choose a new store password, for when the manager forgot hers.
"""
import argparse, ftplib, getpass, io, os, re, secrets, sys, time, webbrowser

HERE = os.path.dirname(os.path.abspath(__file__))
THEME = os.path.join(os.path.dirname(HERE), "theme", "mave")
TEXT = (".php", ".css", ".js", ".json")


def merge_htaccess(old, new):
    """Put our blocks in, keep everything else that is in the file."""
    out = old.replace("\r\n", "\n")
    for m in re.finditer(r"# BEGIN (.+?)\n.*?# END \1\n?", new, re.S):
        name, block = m.group(1), m.group(0).rstrip() + "\n"
        pat = re.compile(r"# BEGIN " + re.escape(name) + r"\n.*?# END " + re.escape(name) + r"\n?", re.S)
        if pat.search(out):
            if name != "WordPress":  # WordPress keeps its own block
                out = pat.sub(lambda _: block, out, count=1)
        else:
            out = (out.rstrip() + "\n\n" if out.strip() else "") + block
    return out


def theme_files():
    """Files in a safe order: new parts first, the files that use them after, style.css (the switch) last."""
    files = []
    for root, _, names in os.walk(THEME):
        for n in names:
            files.append(os.path.relpath(os.path.join(root, n), THEME).replace("\\", "/"))
    order = lambda f: (3 if f == "style.css" else 1 if f == "functions.php" else 2 if "/" not in f or f.startswith(("woocommerce/", "parts/")) else 0, f)
    return sorted(files, key=order)


def connect(host, user):
    pw = getpass.getpass("Hosting password (hidden while typing), then Enter: ").strip()
    try:
        ftp = ftplib.FTP_TLS(host, timeout=60)
        ftp.login(user, pw)
        ftp.prot_p()
        return ftp
    except ftplib.error_perm:
        sys.exit("RESULT: login refused, check the password and run again.")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--user", required=True)
    ap.add_argument("--site", required=True)
    ap.add_argument("--ftp-host", default="ftpupload.net")
    ap.add_argument("--login", default="mave", help="store account for the new-password page")
    ap.add_argument("--clean-orders", action="store_true", help="also open a one-time page that deletes trial orders")
    a = ap.parse_args()
    ftp = connect(a.ftp_host, a.user)
    ftp.cwd("htdocs")
    top = [os.path.basename(n) for n in ftp.nlst("-a")]
    if "wp-load.php" not in top:
        sys.exit("RESULT: the store was not found on the host, nothing changed.")

    made = set()
    def mkdirs(path):
        cur = ""
        for part in path.split("/"):
            cur = f"{cur}/{part}" if cur else part
            if cur not in made:
                try:
                    ftp.mkd(cur)
                except ftplib.error_perm:
                    pass  # already there
                made.add(cur)

    def put(local, remote):
        for attempt in range(3):
            try:
                with open(local, "rb") as fh:
                    ftp.storbinary("STOR " + remote, fh)
                return
            except ftplib.error_temp:
                time.sleep(2)
        sys.exit("RESULT: upload stopped at " + remote + ", run again.")

    files, sent = theme_files(), 0
    sizes = {}
    ftp.voidcmd("TYPE I")
    for i, f in enumerate(files, 1):
        local, remote = os.path.join(THEME, *f.split("/")), "wp-content/themes/mave/" + f
        if not f.endswith(TEXT):  # pictures: only new or different ones
            try:
                if ftp.size(remote) == os.path.getsize(local):
                    continue
            except ftplib.all_errors:
                pass
        mkdirs(os.path.dirname(remote))
        put(local, remote)
        sent += 1
        print(f"\r[{i}/{len(files)}] {f:<50}", end="", flush=True)
    mkdirs("wp-content/mu-plugins")
    put(os.path.join(THEME, "mu", "mave-cache.php"), "wp-content/mu-plugins/mave-cache.php")
    for name in ("apple-touch-icon.png", "apple-touch-icon-precomposed.png"):  # iPhones also look for these by name
        put(os.path.join(THEME, "assets", "img", "mave-app-180.png"), name)
    print(f"\nTHEME: {sent} files sent")

    old = b""
    if ".htaccess" in top:
        buf = io.BytesIO()
        ftp.retrbinary("RETR .htaccess", buf.write)
        old = buf.getvalue()
    with open(os.path.join(HERE, "htaccess.txt"), encoding="utf-8") as fh:
        new = merge_htaccess(old.decode("utf-8", "replace"), fh.read())
    if new.encode() != old:
        ftp.storbinary("STOR .htaccess", io.BytesIO(new.encode()))
        print("ADDRESS AND SPEED RULES: updated")

    # files our own installer left behind (one of them is a copy of the database)
    left = [n for n in top if re.fullmatch(r"part-\d+\.zip|database\.sql(\.gz)?|mave-unpack-[0-9a-f]+\.php|mave-key-[0-9a-f]+\.php", n)]
    for n in left:
        ftp.delete(n)
    print("INSTALLER LEFTOVERS REMOVED:", len(left))
    print("RESULT: the store is updated")

    if not a.clean_orders and input("\nForgot the STORE password? Type y to choose a new one, or just Enter: ").strip().lower() == "y":
        name = f"mave-key-{secrets.token_hex(6)}.php"
        with open(os.path.join(HERE, "reset_link.php"), encoding="utf-8") as fh:
            code = fh.read().replace("__UNTIL__", str(int(time.time()) + 900)).replace("__LOGIN__", re.sub(r"[^\w.@-]", "", a.login))
        ftp.storbinary("STOR " + name, io.BytesIO(code.encode()))
        link = f"https://{a.site}/{name}"
        webbrowser.open(link)
        print("Choose the new password on the page that opened. It works once, for 15 minutes.")
        print("If it does not open on this computer, type this address on your phone:\n  " + link)
    if a.clean_orders:
        name = f"mave-key-{secrets.token_hex(6)}.php"
        with open(os.path.join(HERE, "clean_orders.php"), encoding="utf-8") as fh:
            ftp.storbinary("STOR " + name, io.BytesIO(fh.read().replace("__UNTIL__", str(int(time.time()) + 1800)).encode()))
        link = f"https://{a.site}/{name}"
        webbrowser.open(link)
        print("\nORDERS PAGE: check the list, then press the red button. It works for 30 minutes.")
        print("If it does not open on this computer, type this address on your phone:\n  " + link)
    ftp.quit()


if __name__ == "__main__":
    main()
