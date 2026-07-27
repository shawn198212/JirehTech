"""Remove obsolete public website files after a successful FTPS deployment."""

from __future__ import annotations

import ftplib
import os
from pathlib import Path, PurePosixPath


HOST = os.environ["CPANEL_FTP_SERVER"]
USERNAME = os.environ["CPANEL_FTP_USERNAME"]
PASSWORD = os.environ["CPANEL_FTP_PASSWORD"]
SERVER_DIR = os.environ.get("CPANEL_SERVER_DIR", "/")
LOCAL_DIR = Path(os.environ.get("LOCAL_SITE_DIR", "website_client/website_client"))

PRESERVED_ROOTS = {
    ".ftp-deploy-sync-state.json",
    ".htaccess",
    ".well-known",
    "cgi-bin",
    "private-data",
}


def local_files() -> set[str]:
    return {
        path.relative_to(LOCAL_DIR).as_posix()
        for path in LOCAL_DIR.rglob("*")
        if path.is_file()
    }


def is_preserved(relative_path: str) -> bool:
    first_part = PurePosixPath(relative_path).parts[0]
    return first_part in PRESERVED_ROOTS


def clean_directory(ftp: ftplib.FTP_TLS, relative_dir: str, allowed: set[str]) -> None:
    query_dir = relative_dir or "."
    entries = list(ftp.mlsd(query_dir))

    for name, facts in entries:
        if name in {".", ".."}:
            continue

        relative_path = f"{relative_dir}/{name}".lstrip("/")
        if is_preserved(relative_path):
            continue

        entry_type = facts.get("type", "")
        if entry_type == "dir":
            clean_directory(ftp, relative_path, allowed)
            try:
                ftp.rmd(relative_path)
                print(f"Removed obsolete directory: {relative_path}")
            except ftplib.error_perm:
                pass
        elif entry_type == "file" and relative_path not in allowed:
            ftp.delete(relative_path)
            print(f"Removed obsolete file: {relative_path}")


def main() -> None:
    allowed = local_files()
    with ftplib.FTP_TLS(timeout=30) as ftp:
        ftp.connect(HOST, 21)
        ftp.login(USERNAME, PASSWORD)
        ftp.prot_p()
        ftp.cwd(SERVER_DIR)
        clean_directory(ftp, "", allowed)

    print(f"Authoritative cleanup complete. Current website files: {len(allowed)}")


if __name__ == "__main__":
    main()
