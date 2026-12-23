# 2. Setup

## Accounts

Registering as a BGA developer gives you, by email ("Welcome on BGA Studio"):

- a Studio website login plus numbered test accounts (`<name>0`, `<name>1`, ...; `0` to `3` were used
  for the tutorials here) that share one password,
- an SFTP username and password,
- a database login for phpMyAdmin.

Keep that email out of git. Nothing in this repo needs it: deploys use the SSH key below. The
passwords in it are still what you use to sign in to Studio, to the test accounts and to phpMyAdmin,
so keep the email itself in your mailbox or a password manager.

## SFTP with an SSH key

Password SFTP works, but a key is what the official docs recommend and what lets scripts and AI
agents deploy without ever handling a password.

```powershell
ssh-keygen -t ed25519 -f $env:USERPROFILE\.ssh\id_ed25519_bgastudio -C "bga-studio-deploy"
Get-Content $env:USERPROFILE\.ssh\id_ed25519_bgastudio.pub | Set-Clipboard
```

Paste it at https://studio.boardgamearena.com/controlpanel under "Upload your SSH public key".

**Uploading a key disables password SFTP for the account.** The control panel shows a "Remove the
key and use the password again" button if you want to go back. Any other machine or editor
extension that used the password must switch to a key.

Add a host alias to `~/.ssh/config` so tools need no settings of their own:

```
Host bgastudio
    HostName sftp.studio.boardgamearena.com
    Port 22
    User <your SFTP username>
    IdentityFile ~/.ssh/id_ed25519_bgastudio
    IdentitiesOnly yes
    StrictHostKeyChecking accept-new
```

Check it: `sftp bgastudio` then `ls` should list your project folders.

This is already done on the machine this repo was written on (December 2026). On a new machine,
either copy the private key over or generate a new one and upload it, which replaces the old one.

## The sync tool

`tools/bga_sync.py` needs only Python 3 and the OpenSSH `sftp` client that ships with Windows.

```
python tools/bga_sync.py push <project_dir>             # upload changed files, delete removed ones
python tools/bga_sync.py push <project_dir> --dry-run   # show what would happen
python tools/bga_sync.py push <project_dir> --all       # re-upload everything
python tools/bga_sync.py pull <project_dir>             # download the whole remote project
python tools/bga_sync.py helpers <project_dir>          # refresh _ide_helper.php and bga-framework.d.ts
python tools/bga_sync.py ls <project_dir>
python tools/bga_sync.py rm <project_dir> <remote/path> [...]
```

- The remote folder is the lower-cased name of `<project_dir>`; override with `--remote`.
- It tracks what it uploaded in `<project_dir>/.bga-sync.json` (git-ignored).
- It never uploads dotfiles, `node_modules`, `misc/`, `tests/`, the helper stubs, or names with spaces.
- From another repo, call it by path: `python C:\GitHubPersonal\BGAStudioWork\tools\bga_sync.py push .`
  (run from the game's folder, whose name must match the Studio project name, or pass `--remote`).

Alternatives (VS Code SFTP extension with upload-on-save, WinSCP) are in
[reference/tooling-and-migration.md](reference/tooling-and-migration.md).

## Editor helpers

Studio keeps two generated files in every project folder. `pull` and `helpers` download them:

| File | Use |
|---|---|
| `_ide_helper.php` | PHP stubs of the whole framework: autocompletion and the real signatures |
| `bga-framework.d.ts` | The same for the client `bga` object |

They are read-only on the server, git-ignored here, and worth re-downloading now and then because
the framework moves. Library typings (`bga-cards.d.ts` and so on) are downloadable from
`https://x.boardgamearena.net/data/game-libs/<lib>/1.x/dist/<lib>.d.ts`.

For VS Code: the PHP Intelephense extension picks up `_ide_helper.php` automatically; the
skeleton's `jsconfig.json` wires up the `.d.ts` files.

## Local tools

| Tool | Needed for | Installed here |
|---|---|---|
| Python 3 | `bga_sync.py`, `make_sprite.py` | yes |
| Pillow (`pip install Pillow`) | `make_sprite.py` | yes |
| OpenSSH client | deploy | yes (Windows built-in) |
| Node.js | optional TypeScript/SCSS build, client unit tests | yes |
| PHP 8.4 | `php -l` syntax check before a push, PHPUnit tests | yes |
| Composer | installs PHPUnit per project | yes |

PHP was installed with `winget install --id PHP.PHP.8.4 --scope machine` (the plain command is
refused from an administrator shell). The package ships without a `php.ini`; one was created from
`php.ini-development` with `extension_dir = "ext"` and the `openssl`, `mbstring`, `curl`, `zip` and
`fileinfo` extensions switched on, which Composer and PHPUnit need. Composer is not in winget: its
installer was downloaded from https://getcomposer.org/installer, checked against the published
SHA-384 signature, and run, leaving `composer.phar` in `%USERPROFILE%\tools\composer\`.

```
php -l modules/php/States/PlayCard.php                           # syntax check one file
php %USERPROFILE%\tools\composer\composer.phar install           # once per project: fetch PHPUnit
php vendor/bin/phpunit                                           # run the PHP tests
```

Open a new terminal after installing so `php` is on the PATH. A syntax error that would otherwise
only show when the game page loads on Studio is caught by `php -l` in a second.

## Database access

Each table has its own database, reachable from the DB button in the debug toolbar (phpMyAdmin,
separate login from the welcome email). What is in it and when to use it:
[04-testing.md](04-testing.md). You rarely need it: the Globals and Counters buttons and custom
`debug_` functions cover most inspection.
