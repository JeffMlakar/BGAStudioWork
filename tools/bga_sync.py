#!/usr/bin/env python3
"""Sync a local BGA Studio project folder with the Studio SFTP server.

BGA Studio runs your game from the files in your SFTP home (`/<projectname>/`).
This tool replaces the "upload on save" editor extension with explicit commands,
which is what an AI agent or a script needs.

It only uses the OpenSSH `sftp` client (shipped with Windows 10+, Git for Windows,
macOS and Linux) in batch mode, and authenticates with an SSH key. No password is
ever read, stored or sent by this tool.

Usage (run from anywhere):

    python tools/bga_sync.py push  <project_dir>   # upload new/changed files, delete removed ones
    python tools/bga_sync.py push  <project_dir> --all      # re-upload everything
    python tools/bga_sync.py push  <project_dir> --dry-run  # show what would happen
    python tools/bga_sync.py pull  <project_dir>   # download the whole remote project
    python tools/bga_sync.py helpers <project_dir> # refresh _ide_helper.php + bga-framework.d.ts
    python tools/bga_sync.py ls    <project_dir>   # list remote files
    python tools/bga_sync.py rm    <project_dir> <remote/relative/path> [...]

The remote folder name is the lower-cased name of <project_dir> (BGA project names
are lower case), or --remote NAME.

Connection: by default the ssh host alias `bgastudio` is used (see docs/02-setup.md):

    Host bgastudio
        HostName sftp.studio.boardgamearena.com
        User <your SFTP username>
        IdentityFile ~/.ssh/id_ed25519_bgastudio
        IdentitiesOnly yes

Override with --host or the BGA_SFTP_HOST environment variable.

State: a manifest of what was last uploaded is kept in <project_dir>/.bga-sync.json
(git-ignored). Deleting it makes the next push upload everything.
"""
from __future__ import annotations

import argparse
import fnmatch
import hashlib
import json
import os
import subprocess
import sys
import tempfile
from pathlib import Path

MANIFEST = ".bga-sync.json"

# Never uploaded. Mirrors the ignore list recommended by the BGA docs, plus the
# two read-only helper files that BGA maintains on the server.
IGNORE_NAMES = [
    ".*",                # dotfiles and dot-folders (.git, .vscode, .bga-sync.json ...)
    "node_modules",
    "vendor",
    "playwright-report",
    "test-results",
    "tmp",
    "temp",
    "misc",              # BGA: "extra files, not packaged, not committed"
    "tests",             # local unit tests
    "package-lock.json",
    "vitest.config.*",   # local unit-test tooling
    "coverage",
    "composer.json",
    "composer.lock",
    "phpunit.xml*",
    "yarn.lock",
    "_ide_helper.php",   # read-only on the server, maintained by BGA
    "bga-framework.d.ts",
    "bga-*.d.ts",        # library type definitions, local editor help only
    "*.md",              # README, RULES.md, CLAUDE.md ...: repo documentation, not game files
    "* *",               # BGA rejects file names with spaces
    "*.map",
    "Thumbs.db",
]

HELPERS = ["_ide_helper.php", "bga-framework.d.ts"]


def ignored(rel: Path) -> bool:
    return any(fnmatch.fnmatch(part, pat) for part in rel.parts for pat in IGNORE_NAMES)


def local_files(root: Path) -> dict[str, str]:
    """Return {posix relative path: sha1} for every uploadable file."""
    out = {}
    for dirpath, dirnames, filenames in os.walk(root):
        d = Path(dirpath)
        dirnames[:] = [n for n in dirnames if not ignored((d / n).relative_to(root))]
        for name in filenames:
            rel = (d / name).relative_to(root)
            if ignored(rel):
                continue
            out[rel.as_posix()] = hashlib.sha1((d / name).read_bytes()).hexdigest()
    return out


def q(s: str) -> str:
    """Quote a path for an sftp batch file."""
    return '"' + s.replace("\\", "/").replace('"', '\\"') + '"'


def run_sftp(host: str, commands: list[str], cwd: Path | None = None, quiet: bool = False) -> int:
    with tempfile.NamedTemporaryFile("w", suffix=".sftp", delete=False, encoding="utf-8", newline="\n") as f:
        f.write("\n".join(commands) + "\n")
        batch = f.name
    try:
        proc = subprocess.run(
            ["sftp", "-q", "-b", batch, host],
            cwd=str(cwd) if cwd else None,
            capture_output=True, text=True,
        )
    finally:
        os.unlink(batch)
    if not quiet and proc.stdout.strip():
        print(proc.stdout.rstrip())
    if proc.returncode != 0:
        print(proc.stdout.rstrip(), file=sys.stderr)
        print(proc.stderr.rstrip(), file=sys.stderr)
    return proc.returncode


def cmd_push(args) -> int:
    root: Path = args.project
    manifest_path = root / MANIFEST
    old = {} if args.all or not manifest_path.exists() else json.loads(manifest_path.read_text())
    new = local_files(root)

    changed = sorted(p for p, h in new.items() if old.get(p) != h)
    deleted = sorted(p for p in old if p not in new)
    if not changed and not deleted:
        print("Nothing to sync.")
        return 0

    # '-' prefix: do not abort the batch if the command fails (dir already exists).
    cmds = []
    dirs = set()
    for p in changed:
        parent = Path(p).parent
        while parent.as_posix() not in (".", ""):
            dirs.add(parent.as_posix())
            parent = parent.parent
    cmds.append("-mkdir " + q("/" + args.remote))
    for d in sorted(dirs, key=lambda s: s.count("/")):
        cmds.append("-mkdir " + q("/%s/%s" % (args.remote, d)))
    for p in changed:
        cmds.append("put %s %s" % (q(p), q("/%s/%s" % (args.remote, p))))
    for p in deleted:
        cmds.append("-rm " + q("/%s/%s" % (args.remote, p)))

    for p in changed:
        print("  upload  " + p)
    for p in deleted:
        print("  delete  " + p)
    if args.dry_run:
        print("(dry run, nothing sent)")
        return 0

    rc = run_sftp(args.host, cmds, cwd=root, quiet=True)
    if rc != 0:
        print("SFTP failed; manifest not updated.", file=sys.stderr)
        return rc
    manifest_path.write_text(json.dumps(new, indent=1, sort_keys=True))
    print("Synced %d upload(s), %d deletion(s) to %s:/%s/" % (len(changed), len(deleted), args.host, args.remote))
    return 0


def cmd_pull(args) -> int:
    root: Path = args.project
    root.mkdir(parents=True, exist_ok=True)
    # `get -r remote local` creates/merges into the local folder.
    rc = run_sftp(args.host, ["get -r %s %s" % (q("/" + args.remote + "/."), q("."))], cwd=root, quiet=True)
    if rc == 0:
        (root / MANIFEST).write_text(json.dumps(local_files(root), indent=1, sort_keys=True))
        print("Pulled /%s/ into %s" % (args.remote, root))
    return rc


def cmd_helpers(args) -> int:
    cmds = ["get %s %s" % (q("/%s/%s" % (args.remote, h)), q(h)) for h in HELPERS]
    rc = run_sftp(args.host, cmds, cwd=args.project, quiet=True)
    if rc == 0:
        print("Refreshed " + ", ".join(HELPERS))
    return rc


def cmd_ls(args) -> int:
    return run_sftp(args.host, ["ls -laR " + q("/" + args.remote)])


def cmd_rm(args) -> int:
    cmds = ["rm " + q("/%s/%s" % (args.remote, p.replace("\\", "/"))) for p in args.paths]
    rc = run_sftp(args.host, cmds)
    if rc == 0:
        print("Removed: " + ", ".join(args.paths))
    return rc


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("command", choices=["push", "pull", "helpers", "ls", "rm"])
    ap.add_argument("project", type=Path, help="local project folder")
    ap.add_argument("paths", nargs="*", help="remote relative paths (rm only)")
    ap.add_argument("--remote", help="remote project folder name (default: lower-cased local folder name)")
    ap.add_argument("--host", default=os.environ.get("BGA_SFTP_HOST", "bgastudio"), help="ssh host or alias")
    ap.add_argument("--all", action="store_true", help="push: ignore the manifest and upload everything")
    ap.add_argument("--dry-run", action="store_true", help="push: only print what would be done")
    args = ap.parse_args()
    args.project = args.project.resolve()
    if args.command != "pull" and not args.project.is_dir():
        ap.error("not a folder: %s" % args.project)
    args.remote = (args.remote or args.project.name).lower()
    return {"push": cmd_push, "pull": cmd_pull, "helpers": cmd_helpers, "ls": cmd_ls, "rm": cmd_rm}[args.command](args)


if __name__ == "__main__":
    sys.exit(main())
