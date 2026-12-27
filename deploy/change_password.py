"""
After changing the HOSTING password at the host: put the new one in the store's settings file.

  python -I deploy/change_password.py --user if0_XXXX

Asks for the new password (hidden); never prints it or saves it on this computer.
"""
import argparse, ftplib, getpass, io, re, sys, time

LINE = re.compile(r"""^([ \t]*define\(\s*(['"])DB_PASSWORD\2\s*,\s*)('(?:[^'\\]|\\.)*'|"(?:[^"\\]|\\.)*")(\s*\)\s*;)""", re.M)


def with_password(config, password):
    """The same settings file with only the database password changed."""
    if len(LINE.findall(config)) != 1:
        return None
    quoted = "'" + password.replace("\\", "\\\\").replace("'", "\\'") + "'"
    return LINE.sub(lambda m: m.group(1) + quoted + m.group(4), config)


def login(host, user, password, tries=10, wait=30):
    """The host needs a few minutes to accept a new password everywhere: keep trying."""
    for i in range(tries):
        ftp = ftplib.FTP_TLS(host, timeout=60)
        try:
            ftp.login(user, password)
            ftp.prot_p()
            return ftp
        except ftplib.error_perm:
            ftp.close()
            if i + 1 < tries:
                print(f"\rNot accepted yet, trying again ({i + 1}/{tries})... Ctrl+C to stop", end="", flush=True)
                time.sleep(wait)
    sys.exit("\nRESULT: login refused, nothing changed. Check the new password and run again.")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--user", required=True)
    ap.add_argument("--ftp-host", default="ftpupload.net")
    a = ap.parse_args()
    pw = getpass.getpass("NEW hosting password (hidden while typing), then Enter: ").strip()
    if not pw:
        sys.exit("RESULT: nothing typed, nothing changed.")
    if pw != getpass.getpass("Type it once more, then Enter: ").strip():
        sys.exit("RESULT: the two are different, nothing changed. Run again.")
    ftp = login(a.ftp_host, a.user, pw)
    ftp.cwd("htdocs")

    def read():
        buf = io.BytesIO()
        ftp.retrbinary("RETR wp-config.php", buf.write)
        return buf.getvalue()

    old = read()
    new = with_password(old.decode("utf-8", "surrogateescape"), pw)
    if new is None:
        sys.exit("\nRESULT: the settings file looks different than expected, nothing changed.")
    new = new.encode("utf-8", "surrogateescape")
    if new == old:
        sys.exit("\nRESULT: the store already has this password.")
    for _ in range(3):
        try:
            ftp.storbinary("STOR wp-config.php", io.BytesIO(new))
            if read() == new:
                ftp.quit()
                print("\nRESULT: the store has the new password")
                return
        except ftplib.error_temp:
            pass
        time.sleep(2)
    ftp.storbinary("STOR wp-config.php", io.BytesIO(old))
    sys.exit("\nRESULT: could not save the settings file, the old one was put back. Run again.")


if __name__ == "__main__":
    main()
