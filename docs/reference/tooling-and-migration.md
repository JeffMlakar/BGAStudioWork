# Tooling, AI assistance, shared code and migration

Local development environment for BGA Studio, what the docs say about AI agents, community
resources, and the old-API -> new-API migration tables. Official docs
(doc.studio.boardgamearena.com) win over the wiki; wiki-only items are marked *(wiki)* and old
mechanisms **legacy**. Placeholders such as `<studio-username>` stand for values from your Studio
welcome email - never commit real ones.

## Table of contents

1. [How code reaches Studio](#1-how-code-reaches-studio)
2. [SFTP connection facts and authentication](#2-sftp-connection-facts-and-authentication)
3. [VS Code setup (official)](#3-vs-code-setup-official)
4. [VS Code SFTP variants from the wiki](#4-vs-code-sftp-variants-from-the-wiki)
5. [Other sync tools (WinSCP, Nautilus, sshfs + lsyncd, rsync, lftp, CI)](#5-other-sync-tools)
6. [Which files are uploaded and which are not](#6-which-files-are-uploaded-and-which-are-not)
7. [IDE helpers: `_ide_helper.php` and `bga-framework.d.ts`](#7-ide-helpers)
8. [PHP, JS/TS language support, formatters, generators, snippets, unit tests](#8-language-support-and-editor-extras)
9. [Version control](#9-version-control)
10. [Other tools (images, diagrams, project management, validation)](#10-other-tools)
11. [AI agents for BGA development](#11-ai-agents-for-bga-development)
12. [Community code-sharing resources](#12-community-code-sharing-resources)
13. [Migration guide: structure](#13-migration-guide-structure)
14. [Migration guide: PHP API old -> new](#14-migration-guide-php-api-old---new)
15. [Migration guide: JS API old -> new](#15-migration-guide-js-api-old---new)
16. [Migration guide: dojo -> vanilla JS](#16-migration-guide-dojo---vanilla-js)
17. [PHP 8 pitfalls](#17-php-8-pitfalls)
18. [Modernization steps (official skill)](#18-modernization-steps-official-skill)
19. [Unclear / verify](#19-unclear--verify)
20. [Sources](#sources)

---

## 1. How code reaches Studio

Games run only on the Studio servers. Each project has a folder on the Studio SFTP server; you edit
locally and upload. There is no local runtime. The loop is: save -> auto-upload -> reload the table
in the browser. Studio keeps the server copy under its own version control (svn) with limited
history/restore; a production build is made from the control panel.

Methods the docs mention for getting files onto the server:

| Method | Auth | Continuous? | Source |
|---|---|---|---|
| VS Code extension "SFTP" by satiromarra (`satiromarra.code-sftp`), upload on save | SSH key (recommended) or SFTP password | yes | official |
| VS Code extension "SFTP" by Natizyskunk (`Natizyskunk.sftp`), upload on save + file watcher | password or `privateKeyPath` | yes | wiki (has a known bug, see 4) |
| "WireFerry" (mentioned by name only as an alternative to try) | - | - | wiki |
| WinSCP, "keep remote directory up to date" one-way sync | password or key | yes | wiki |
| Nautilus "Connect to server" (mount, edit in place) | password or key | n/a (no local copy) | wiki |
| `sshfs` mount + `lsyncd` (rsync) background sync, or on-demand `rsync` | default SSH key (password possible but insecure) | yes / on demand | wiki |
| `lftp` `mirror --reverse` | password in URL (or key) | one-shot | wiki |
| GitHub push -> automatic deploy to BGA (forum post) | secret in CI | on push | wiki |
| BGA Workbench (unofficial PHP library with deploy utilities) | - | - | wiki |
| Control panel "copy code from another project onto current project" (server-side copy, e.g. from `emptygame`) | n/a | n/a | wiki |

---

## 2. SFTP connection facts and authentication

| Setting | Official docs | Wiki (older) |
|---|---|---|
| Host | `sftp.studio.boardgamearena.com` | `1.studio.boardgamearena.com` |
| Port | `22` | `2022` |
| Protocol | `sftp` | `sftp` |
| Username | `<your SFTP username>` from the welcome email | same |
| Remote path | `/<your project name>/` (keep both slashes) | same |

The two sources disagree on host and port; see section 19. The welcome email ("Welcome on BGA
Studio") contains the server address and SFTP credentials; these are **separate** from the Studio
website login.

### SSH key (recommended by the official docs)

1. Check for an existing key: `ls ~/.ssh/*.pub` (PowerShell on Windows). `id_ed25519.pub` or `id_rsa.pub` means you have one.
2. Otherwise create one: `ssh-keygen -t ed25519 -C "<your-email>"`; accept the default location `~/.ssh/id_ed25519`; passphrase recommended but optional. On Windows 10/11 this works in PowerShell and files go to `C:\Users\<you>\.ssh\`.
   - `~/.ssh/id_ed25519` = private key, never share. `~/.ssh/id_ed25519.pub` = public key, the one to upload.
3. Copy the public key: Linux `cat ~/.ssh/id_ed25519.pub`; macOS `pbcopy < ~/.ssh/id_ed25519.pub`; Windows `Get-Content $env:USERPROFILE\.ssh\id_ed25519.pub | Set-Clipboard`.
4. Studio Control Panel <https://studio.boardgamearena.com/controlpanel> > panel **"Upload your SSH public key"** > paste > **Upload**.
5. Reference the **private** key file in the client config (`privateKeyPath`), not the `.pub`.

**Consequence *(wiki)*:** once an SSH key is uploaded, password authentication is disabled automatically for the account.

### Password (not recommended)

Use the SFTP password from the welcome email in the client (`"password"` key). Never put it in a
committed file: public repositories are crawled for credentials, and the wiki records an attack on
Studio in June 2020 for exactly that reason.

---

## 3. VS Code setup (official)

1. Install VS Code. Create a local folder **named exactly like the project** (e.g. under a `studio-projects` parent) and open it with "Open folder".
2. Install **SFTP (by satiromarra)**: <https://marketplace.visualstudio.com/items?itemName=satiromarra.code-sftp>.
3. Command palette (Ctrl+Shift+P / Cmd+Shift+P) > **SFTP: config**. This creates `.vscode/sftp.json`; edit it directly:

```json
{
    "name": "BGA",
    "host": "sftp.studio.boardgamearena.com",
    "protocol": "sftp",
    "port": 22,
    "username": "<your SFTP username>",
    "privateKeyPath": "<path to your private key>",
    "remotePath": "/<your project name>/",
    "uploadOnSave": true,
    "ignore": [
        ".*",
        "playwright-report",
        "test-results",
        "tmp",
        "temp",
        "misc",
        "vendor",
        "package-lock.json",
        "yarn.lock",
        "node_modules",
        "* *"
    ],
    "syncOption": {
        "skipCreate": false,
        "delete": true
    }
}
```

   For password auth replace the `privateKeyPath` line with `"password": "<your SFTP password>",` (and then keep the file out of git).

   Key meanings: `uploadOnSave` uploads each file as you save it; `ignore` patterns are never transferred (`".*"` = all dot-files/folders such as `.vscode`, `.git`; `"* *"` = any name containing a space); `syncOption.delete: true` deletes the remote file when it is deleted locally; `syncOption.skipCreate: false` means new local files **are** created remotely (inverted option).

4. **First sync, once:** command palette > **SFTP: Download Project**. Downloads the whole project.
5. **Download the helpers:** right-click `_ide_helper.php` > Download file; same for `bga-framework.d.ts`. Repeat regularly (section 7).
6. **Daily use:** just save. To force an upload: right-click a file or folder > **Upload file** / **Upload folder**.

Then set up PHP and JS support (section 8).

---

## 4. VS Code SFTP variants from the wiki

### 4.1 Natizyskunk extension (older recommendation)

<https://marketplace.visualstudio.com/items?itemName=Natizyskunk.sftp>. Known problem (noted as of
2026-09-01): files can download **empty** with `TypeError: isDate is not a function`. If that
happens do not type into those files - with auto-upload on you would overwrite the server copies.
The wiki itself recommends the satiromarra extension instead (its config wizard can be ignored;
edit `sftp.json` directly) and mentions WireFerry as something else to try.

Wiki config (differs in host/port/ignore list):

```json
{
    "name": "BGA",
    "host": "1.studio.boardgamearena.com",
    "protocol": "sftp",
    "port": 2022,
    "username": "<your SFTP username>",
    "password": "<your SFTP password>",
    "remotePath": "/<your project name>/",
    "uploadOnSave": true,
    "ignore": [
        ".vscode", ".git", ".DS_Store", "package-lock.json", "yarn.lock", "misc",
        "node_modules", "_ide_helper.php", "bga-framework.d.ts", "* *",
        "sync-helpers.sh", "vendor", ".phpunit.cache"
    ],
    "syncOption": { "skipCreate": false, "delete": true }
}
```

- With an uploaded SSH key replace `password` by `"privateKeyPath": "<path_to_your_private_key>"` (e.g. `~/.ssh/id_rsa`, not the `.pub`).
- For the very first download, leave `_ide_helper.php` out of `ignore` so it is fetched; add it afterwards.
- Force upload in this extension: command palette > **SFTP: Sync Local -> Remote**.
- Permission error when creating/deleting nested folders: `chmod -R 755 <your directory name>` locally, then force sync.

### 4.2 Keeping credentials out of the repository (split settings)

Put the connection in VS Code **user** settings and only a reference in the project:

```json
// user settings.json
"remotefs.remote": {
    "bgadev": {
        "name": "BGA",
        "host": "<studio-sftp-host>",
        "protocol": "sftp",
        "port": <studio-sftp-port>,
        "username": "<studio-username>",
        "privateKeyPath": "~/.ssh/id_rsa"
    }
}
```
```json
// <project>/.vscode/sftp.json  (safe to commit)
{
    "remote": "bgadev",
    "remotePath": "/<yourproject>/",
    "uploadOnSave": true,
    "ignore": [".git"],
    "syncOption": { "skipCreate": false, "delete": true },
    "watcher": {
        "files": "**/*.{js,css}",
        "autoUpload": true,
        "autoDelete": true
    }
}
```

### 4.3 File watcher / auto-upload of generated files

`uploadOnSave` only catches files saved in the editor. Files written by a build step (TypeScript ->
JS, SCSS -> CSS) need the `watcher` block above: `files` glob, `autoUpload`, `autoDelete`. Not
needed when you use no code generators. (The `watcher`/`remotefs.remote` keys are documented by the
wiki for the Natizyskunk extension; whether the satiromarra extension accepts the same keys is not
stated.)

---

## 5. Other sync tools

*(All wiki. The wiki states the SSH port is 2022 and that every recipe must include it.)*

- **WinSCP (Windows)** <http://winscp.net/>: map the remote project directory to a local one and enable continuous one-way sync. Password or key.
- **Nautilus (Linux):** "Connect to server" with `sftp://<studio-sftp-host>:<port>`; edit the mounted folder directly. No local copy, so no work when the connection drops.
- **sshfs + lsyncd (Linux):** mount the remote with sshfs, mirror a local workspace into the mount on every save:

```bash
#!/bin/bash
BASE=$(dirname "$0"); REMOTE=$BASE/remote; LOCAL=$BASE/workspace; GAME=<gamename>
fusermount -u "$REMOTE"                                   # unmount stale mount
sshfs -p <port> <studio-username>@<studio-sftp-host>: "$REMOTE"   # default SSH key uploaded to Studio
killall lsyncd
lsyncd -delay 1 -rsync "$LOCAL/$GAME/" "$REMOTE/$GAME"
```
  sshfs is flaky and needs occasional restarts; the local copy keeps you working. On-demand variant: `rsync -vlrt $LOCAL/$GAME/ $REMOTE/$GAME`. Piping the password into sshfs (`-o password_stdin`) is possible but insecure; use a key.
- **lftp** <https://lftp.yar.ru/> (Linux `apt-get install lftp`, macOS `brew install lftp`): one-shot mirror, parallel transfers:

```sh
lftp sftp://<studio-username>:<password>@<studio-sftp-host>:<port>/ \
  -e "mirror --reverse --parallel=10 --delete /local/path/to/<project>/ <project>/; exit"
```
  Trailing `/` on both directories is required. Files with identical time+size are skipped; with several developers add `--ignore-time` (size only).
- **GitHub -> BGA auto-deploy:** forum post <https://forum.boardgamearena.com/viewtopic.php?f=12&t=13370&start=10#p59537>.
- **BGA Workbench** <https://github.com/danielholmes/bga-workbench>: unofficial, unsupported PHP library with deploy and test utilities.

---

## 6. Which files are uploaded and which are not

The docs do not give a positive list; the rule is "the whole project folder minus the ignore list".

- **Must reach the server:** everything the game runs from - `modules/php/**` (incl. `Game.php`, `States/`), `modules/js/**` (the built `.js`), the game `.css`, `img/**`, `dbmodel.sql`, `gameinfos.*`, `gameoptions.json`, `gamepreferences.json`, `stats.json`, and any legacy files still in use (`states.inc.php`, `material.inc.php`, `*.action.php`, `*.view.php`, `*.tpl`).
- **Build outputs** (JS from TS, CSS from SCSS) must be uploaded too - via the watcher (4.3) or a manual folder upload.
- **Never uploaded (ignore lists):** dot-files/folders (`.vscode`, `.git`, `.DS_Store`, `.phpunit.cache`), `node_modules`, `vendor`, `package-lock.json`, `yarn.lock`, `misc`, `tmp`, `temp`, `playwright-report`, `test-results`, `sync-helpers.sh`, and any path containing a space (`"* *"`).
- **Read-only on the server, download only:** `_ide_helper.php`, `bga-framework.d.ts` (the wiki's list ignores them explicitly; the official list does not).
- Keep scratch material (test HTML, docs for AI agents, source art, CSVs for generators) under `misc/`, which both ignore lists exclude.
- After uploading certain config files a **Reload** button on the game's management page is required (see `debugging-and-troubleshooting.md` section 14).

---

## 7. IDE helpers

- `_ide_helper.php` - PHP declarations of the framework (classes, methods, parameters). Lets Intelephense autocomplete and flag errors.
- `bga-framework.d.ts` - TypeScript declarations of the client framework (`this.bga.*` etc.). Reference it from `tsconfig.json` (TypeScript) or `jsconfig.json` (JavaScript) so IntelliSense uses it.
- Both are maintained by BGA as **read-only files in your project's SFTP folder** and are updated when the framework changes. Download them into the project root, and re-download whenever a framework function shows as unknown (red underline).
- Community extension of these descriptors: <https://github.com/nalka0/bga-descriptors>. Fully typed TS template: <https://github.com/NevinAF/bga-ts-template>.

Smoke tests from the official page:

- PHP: in `modules/php/Game.php` constructor type `$this->bga->` - completion should list the bga sub-objects (Ctrl+Space); `$this->bga->TEST;` should be underlined as an error on save.
- JS: in `modules/js/Game.js` constructor type `this.bga.` - same; `this.bga.TEST;` should be flagged.

---

## 8. Language support and editor extras

### 8.1 PHP

- Extension: **PHP Intelephense** <https://marketplace.visualstudio.com/items?itemName=bmewburn.vscode-intelephense-client> (reads `_ide_helper.php`, which plain VS Code cannot).
- Install **PHP 8.4** locally; verify with `php -v`.
- User settings (JSON):

```json
{
    "php.validate.executablePath": "<path to php, e.g. C:/php/php.exe>",
    "php.suggest.basic": false,
    "intelephense.environment.phpVersion": "8.4.0",
    "intelephense.diagnostics.enable": true,
    "[php]": { "editor.defaultFormatter": "bmewburn.vscode-intelephense-client" }
}
```
  `php.validate.executablePath` feeds VS Code's built-in `php -l` syntax check; Intelephense analyses without running PHP and `phpVersion` is the language level it assumes.
- **Legacy material file warning:** properties assigned in `material.inc.php` (e.g. `$this->token_types`) show as undefined. Either declare them on the class (`private array $token_types;`) or set `"intelephense.diagnostics.undefinedProperties": false`.
- Other PHP extensions listed by the wiki: PHP IntelliSense (`zobo.php-intellisense`), PHP Debug (`xdebug.php-debug`, local only).

### 8.2 JavaScript / TypeScript

VS Code's built-in TS language service is enough; no extension. Types come from
`bga-framework.d.ts` via `tsconfig.json`/`jsconfig.json`. JS benefits through inference and JSDoc.
*(wiki)* Full IDE support applies to the post-2025 dojo-less framework; it does not really work for
old dojo projects.

### 8.3 Code generators on save

Extension **Run on Save** <https://marketplace.visualstudio.com/items?itemName=emeraldwalk.RunOnSave>
(skip if not using TS/SCSS). In `settings.json`:

```json
"emeraldwalk.runonsave": {
    "commands": [
        { "match": ".*\\.(ts|json)$", "isAsync": true, "cmd": "npm run build:ts" },
        { "match": ".*\\.scss$",      "isAsync": true, "cmd": "npm run build:scss" }
    ]
}
```
`build:ts` and `build:scss` are the scripts of the default project `package.json`. *(wiki)* The
same mechanism can run any generator, e.g. a PHP script producing `material.inc.php` from
`misc/<name>_material.csv` (match `misc/.*material\\.csv$`).

### 8.4 Formatter and linters

- *(wiki)* Prettier (`esbenp.prettier-vscode`) with the PHP plugin, configured in `package.json`:

```json
"devDependencies": { "@prettier/plugin-php": "^0.22", "prettier": "^3.6" },
"prettier": { "plugins": ["@prettier/plugin-php"], "braceStyle": "1tbs", "printWidth": 140, "trailingComma": "none" }
```
- Official setup instead uses Intelephense as the PHP formatter. Pick one.
- Static checks: Intelephense diagnostics; `php -l`; Control Panel > Manage Games > your project > **Check project** (static analysis incl. translation issues); `'exception_on_warning' => true` in game infos turns PHP warnings into exceptions so they are noticed.
- One-click extension bundle *(wiki)*: "BGA Extension Pack" (`NevinFoster.bga-extension-pack`), also includes SQLTools (`mtxr.sqltools`).

### 8.5 Snippets

*(wiki)* File > Preferences > Configure User Snippets > `php` to add boilerplate snippets (the
example given is a `players` prefix expanding to a `loadPlayersBasicInfos()` loop).

### 8.6 Unit testing

- PHP *(wiki)*: install PHPUnit with composer outside the project (e.g. `composer require --dev phpunit/phpunit ^13` in a home-directory folder) and add that folder to `"intelephense.environment.includePaths"`. Details on the wiki page "Testing by developer".
- Front-end: the official docs have a "Unit testing" page under Front-end (not in this file's sources); the official ignore list's `playwright-report` and `test-results` entries indicate Playwright output folders.

---

## 9. Version control

- Studio keeps server-side svn history with limited view/restore. Keep your own git repository as well.
- GitHub convention: `github.com/<yourname>/bga-<yourgame>`, topic tag `boardgamearena`, and list the repo on the BGA Code Sharing wiki page.
- **Never publish:** high-resolution publisher artwork (only web-resolution assets, with a separate licence note stating the art is copyrighted and not under a free licence), and **never any file containing the SFTP password**.
- If `sftp.json` is to be committed, use key auth and the split-settings layout (4.2). Otherwise keep `.vscode/sftp.json` git-ignored.

---

## 10. Other tools

**Project management**

- Reset a project to the template: control panel project page > "Source code version control" > "Copy code from another project onto current project" (wiki calls the control "Override"), source project `EmptyGame`/`emptygame`. Do not delete and recreate the project. The same control copies any project onto yours (rename/copy).
- Offline rename script (needs PHP CLI): `php bgaprojectrename.php <originalProjectPath> <renamedCopyPath>` from <https://github.com/elaskavaia/bga-sharedcode/blob/master/misc/bgaprojectrename.php>. If you copy template files by hand you must rename `emptygame.css` and every `emptygame` occurrence yourself.
- Projects list where any developer can add themselves read-only to (almost) any project: <https://studio.boardgamearena.com/#!projects>. Not listed = private, already published (toggle the radio button), not developed on Studio, or not to be copied.

**State machine diagram** (legacy `states.inc.php` input): download `generate_state_diagram.php` from bga-sharedcode (`misc/`) into the project root, run `php generate_state_diagram.php > graph.dot`, view with the "Graphviz Interactive Preview" VS Code extension or `dot -Tpng -o graph.png graph.dot`. Colours: game states yellow, active-player blue, multi-active green. Boilerplate generator from such a machine: <https://github.com/xmakina/bga-statemachinegenerator>.

**Images**

- ImageMagick `montage` to stitch and resize into a sprite, e.g. `montage Tiles*.png -tile 1 -geometry 128x128+0+0 out/tiles128.jpg` (order = file-name order; convert opaque art to JPG to save megabytes).
- GIMP for everything else. Lossless shrinking: <https://tinypng.com/>, <http://www.iloveimg.com/>.
- Extract images from a rulebook PDF: <https://www.ilovepdf.com/>, <http://www.extractpdf.com/>, or `pdfimages` on Linux.
- Inkscape sprite sheets: import SVGs (Ctrl+I) rather than paste.

**Reference sites:** hex grids <https://www.redblobgames.com/grids/hexagons/>; CSS shapes
<https://css-tricks.com/examples/ShapesOfCSS/>; CSS resources
<https://dev.to/lissy93/super-useful-css-resources-1ba3>; stroked text
<https://blog.logrocket.com/create-beautiful-stroked-text-css/>; box model and SVG
<https://www.freecodecamp.org/news/how-to-use-css-box-model-and-style-svg-images/>; colour-blind
palettes <https://jfly.uni-koeln.de/color/> and
<https://mikemol.github.io/technique/colorblind/2018/02/11/color-safe-palette.html>; textures and
sounds <http://www.grsites.com/archive/textures/>; browser support <https://caniuse.com/>.

**Validators:** PHP <https://phpcodechecker.com/>, JS <http://esprima.org/demo/validate.html>, CSS <http://jigsaw.w3.org/css-validator/>.

**Other editors *(wiki)*:** Eclipse PDT (plus Tern for dojo-style JS); gedit can highlight `.tpl` as HTML by adding `*.tpl` to the `globs` of `html.lang`.

---

## 11. AI agents for BGA development

### 11.1 Official skills (doc.studio "AI tooling" page)

BGA publishes two agent **skills** as ZIP downloads.

| Skill name | Purpose | Download (relative to the doc site) | Maturity |
|---|---|---|---|
| `create-bga-game-project` | Develop a game from freshly generated project files plus its rules. Lists workflows for preparation, gameplay, interface, testing and polish, then waits for you to choose | `https://doc.studio.boardgamearena.com/assets/downloads/create-bga-game-project.zip` | **Alpha / work in progress**; BGA asks for feedback |
| `modernize-bga-game-project` | Migrate an old project to the current framework. By default only lists the modernization steps; runs the ones you name (or all if explicitly asked), in order, respecting prerequisites | `https://doc.studio.boardgamearena.com/assets/downloads/modernize-bga-game-project.zip` | - |

Installation:

1. Download the ZIP and extract it. Keep the **whole folder** (`SKILL.md`, `references/`, `agents/`). Copying only `SKILL.md` drops the workflow instructions.
2. Copy the folder into the tool's global skills directory (create parents as needed):

| Tool | Resulting path | Tool's skills docs |
|---|---|---|
| Codex | `~/.agents/skills/<skill-name>/SKILL.md` | <https://learn.chatgpt.com/docs/build-skills> |
| Claude Code | `~/.claude/skills/<skill-name>/SKILL.md` | <https://code.claude.com/docs/en/skills> |
| Cursor | `~/.cursor/skills/<skill-name>/SKILL.md` | <https://cursor.com/docs/skills> |
| GitHub Copilot | `~/.copilot/skills/<skill-name>/SKILL.md` | <https://docs.github.com/en/copilot/concepts/customizations/agent-skills> |
| Gemini CLI | `~/.gemini/skills/<skill-name>/SKILL.md` | <https://geminicli.com/docs/cli/skills/> |

   (`~` = user home directory.)
3. Open the game project and start a **new** agent session.

Recommended prompts (paraphrased from the page):

- Create: ask the agent to use the `create-bga-game-project` skill to list the available workflows for this game.
- Modernize: ask it to use the `modernize-bga-game-project` skill to list the modernization steps and to wait for your selection before changing files. Follow up with "do the first workflow, then list the remaining ones" or "do the first five, then list the remaining ones".

Official cautions: run steps **one at a time**, review and commit after each; the skill helps but
does not guarantee working code - always double-check the result.

### 11.2 Community guidance (wiki "Using AI for BGA game development")

- **Limitation (as of Apr 2026):** no model can fully code a meaningful game on the BGA framework unaided. Generated code needs developer review.
- **Useful for:** boilerplate; turning a rulebook into structured logic and state machines; unit tests for game operations; converting component spreadsheets into PHP data; analysing execution traces of state machine flows; mining patterns from open-source games; client UI code (TS/JS) for token rendering and animation; reviewing for BGA pitfalls and anti-patterns; CSS/SCSS for card layouts and sprite positions from images; explaining the framework or a codebase; checking against BGA UI guidelines; migrating from the old framework.
- **Project docs to give the agent** (suggested location `misc/docs`, plus the tool's `/init`-style command):
  - `CLAUDE.md` (or `AI.md`) in the project root - top-level instructions read automatically.
  - `RULES.md` - the exact rules converted from the PDF, **not summarised**.
  - `DESIGN.md` - software design (ask the AI to draft it if missing).
  - `PROCEDURES.md` - workflows to follow (may reference skills).
  - `PLAN.md` - implementation plan while incomplete.
  - `TODO.md` - remaining items once mostly complete.
  - `ASSETS.md` - asset pipeline (PDF sources, sprite sheets, conversion steps, sounds, fonts).
- **Skills are the preferred way to store workflows.** Community skills are not affiliated with BGA.
- **`claude-code-bga`** <https://github.com/rbellec/claude-code-bga> (MIT), a Claude Code skill for the 2025+ framework:
  - project setup: Makefile, SFTP deploy, config files, git workflow;
  - framework patterns: PHP state machine and ES6 client, on-demand reference guides for the standard libraries (Deck, BgaCards, Stock, Counter, Scrollmap, ...);
  - rules clarification: ambiguities are logged as tracked questions/assumptions for the game's author rather than guessed;
  - automated deploy-and-test loop through the **Claude in Chrome** extension: deploy, start a hotseat table on Studio, read the browser console for PHP/JS errors, fix, repeat (about 30 s per cycle);
  - known pitfalls with fixes: `dbmodel.sql` comments, table-name conflicts, zombie handling, others.
  - Used for several Studio games (<https://github.com/rbellec/BGA_quantum_tic_tac_toe>, <https://github.com/rbellec/Go-On-Rasalva-on-BGA>), a legacy migration, and walking rule edge cases on Studio tables. It automates plumbing and the test cycle, not design decisions.
- **MCP:** the Chrome DevTools MCP server lets an agent see the running game: <https://developer.chrome.com/blog/chrome-devtools-mcp>.
- **General prompt/CLAUDE.md advice links** (Reddit threads, not BGA-specific): <https://www.reddit.com/r/ClaudeAI/comments/1us9hfz/asked_claude_what_in_my_docs_was_hurting_its/>, <https://www.reddit.com/r/ClaudeAI/comments/1uc7izy/i_added_a_clause_to_andrej_karpathys_4_claudemd/>, <https://www.reddit.com/r/ClaudeAI/comments/1t4ncbj/10_things_about_claude_that_took_me_way_too_long/>.
- The migration guide's header says the up-to-date, AI-oriented migration documentation is the `modernize-bga-game-project` skill. Its 25 steps, their order and prerequisites are summarised in section 18.

---

## 12. Community code-sharing resources

Reminder from the wiki: these are not official BGA components.

**Templates, libraries, tools**

| Resource | URL | What it is |
|---|---|---|
| bga-sharedcode | <https://github.com/elaskavaia/bga-sharedcode> | Example components, token DB module (`modules/tokens.php`), PHP framework stubs for local runs, utility scripts (project rename, state diagram, material generator) |
| bga-dojoless | <https://github.com/elaskavaia/bga-dojoless> | TypeScript template with minimal dojo, VS Code friendly |
| tisaac-boilerplate | <https://github.com/bga-devs/tisaac-boilerplate/> | Boilerplate with extended base functions and code structure |
| bga-ts-template | <https://github.com/NevinAF/bga-ts-template> | Type-safe template; typings for all framework components |
| bga-descriptors | <https://github.com/nalka0/bga-descriptors> | Community-enhanced `bga-framework.d.ts`, library `.d.ts` files and `_ide_helper.php` |
| bga-workbench | <https://github.com/danielholmes/bga-workbench> | Unofficial PHP tooling for deployment and tests |
| UndoFunctions | <https://github.com/Ginso/UndoFunctions> | Undo of single actions (not only whole turn); DB wrapper that parses numbers/bools/JSON |
| bga_scrollmap | <https://github.com/yansnow78/bga_scrollmap> | Scrollmap replacement with zoom (wheel + modifier key, pinch), tile-sized panning, long-press buttons, better mobile handling |
| Scrollmap Plus | in the Patchwork project, `modules/extscrollmap.js` | Scrollmap with fixes, better drag, single-axis mode |
| bga-help | <https://github.com/thoun/bga-help/> (demo <https://thoun.github.io/bga-help/demo/index.html>) | Floating help buttons bottom-left |
| bga-cards demo | <https://thoun.github.io/bga-cards/demo/index.html> | Card layouts and animations showcase |
| State machine generator | <https://github.com/xmakina/bga-statemachinegenerator> | Boilerplate from a state diagram |
| GitHub topic | <https://github.com/topics/boardgamearena> | Discover more repos |
| BGA devs blog (translations summary) | <https://bga-devs.github.io/blog/posts/translations-summary/> | Guide to translation handling |

**CodePens**

| Topic | URL |
|---|---|
| 4-sided die | <https://codepen.io/mrkiffie/pen/doVZgW>, <https://codepen.io/VictoriaLa/pen/JjZNezr> |
| 6-sided die (3D) | <https://codepen.io/VictoriaLa/pen/QWBBbwz> |
| 8-sided die | <https://codepen.io/VictoriaLa/pen/YzMPeGq> |
| 12-sided die | <https://codepen.io/VictoriaLa/pen/xxLLxOP>, <https://codepen.io/hoursgoby/pen/GRwQzxo> |
| 20-sided die | <https://codepen.io/vicentemundim/details/cenIh> |
| Move via phantom clone on an over-surface (survives scale/rotate parents) | <https://codepen.io/VictoriaLa/pen/gORvdJo> |
| Move by direct positioning, no absolute positioning required | <https://codepen.io/VictoriaLa/pen/dyzgKVX> |
| Flex layout for responsive boards | <https://codepen.io/VictoriaLa/pen/XWjJJgG> |
| Resource / meeple elements | <https://codepen.io/VictoriaLa/pen/emYgLzR> |
| Playing-card sprite CSS | <https://codepen.io/VictoriaLa/pen/mdMzRxa> |
| Tetris-shaped tiles | <https://codepen.io/VictoriaLa/pen/OJmoZGw> |

**Algorithms - games to read (no direct links in the wiki):** hex grid (Tapestry, Tumbleweed, Gaia Project, Gold West); shortest path on hex, Dijkstra (Memoir '44); largest area on hex (Tapestry); largest area on square grid (Kingdomino); tetris piece rotate/flip/fit (Patchwork); line of sight on hex (Memoir '44).

**Open-source games worth knowing** (the wiki lists about 70; those with a stated speciality or tutorial value first)

| Game | URL | Note |
|---|---|---|
| Hearts (tutorial) | <https://github.com/elaskavaia/bga-heartsla> | Reference tutorial implementation |
| Bonsai | <https://github.com/PhilipDavis/BGA-Bonsai> | Client action stack for undo, generator-based turn workflows, infinite hex grid, single JSON blob state, animated scorepad |
| Fled | <https://github.com/PhilipDavis/BGA-Fled> | All data in one JSON blob |
| Quantum Tic-Tac-Toe | <https://github.com/rbellec/BGA_quantum_tic_tac_toe> | Built with the claude-code-bga skill on the new framework |
| Go On Rasalva | <https://github.com/rbellec/Go-On-Rasalva-on-BGA> | Same |
| Hardback | <https://github.com/quietmint/bga-hardback> | Its game class is the static-instance example on the PHP 8 page |
| Gangsta! | <https://github.com/joesimpson/bga-gangsta> | Git history only from V2 (maintainer change) |
| Big Monster | <https://github.com/nmatton/bigmonster> | Named as a user of the zoomable scrollmap |
| Battle for Hill 218 | <https://github.com/danielholmes/battle-for-hill-218> | Same developer as bga-workbench |

Listed by the wiki without any comment (pick by similarity to your game): Santorini
<https://github.com/AntonioSoler/bga-santorini>, Teotihuacan
<https://github.com/Trompetenhut/bga-teotihuacan>, Marco Polo <https://github.com/rcitaliano/MarcoPolo>,
Love Letter <https://github.com/ShaPhi7/loveletter>, Coup: City State
<https://github.com/quietmint/bga-coupcitystate>, Taluva <https://github.com/quietmint/bga-taluva>,
Tablut <https://github.com/Lucas-C/tablut>, Now Boarding <https://github.com/quietmint/bga-nowboarding>,
Copenhagen <https://github.com/JoeProgram/bga-copenhagen>, Dungeon Roll
<https://github.com/MartinGoulet/bga-dungeonroll>, Homesteaders <https://github.com/npatron/bga-homesteaders>,
Deep Regrets <https://github.com/JamesGames7/bga-deepRegrets>. The full list (about 70 games,
including Bitbucket/GitLab/Codeberg projects) is on the wiki page.

---

## 13. Migration guide: structure

Announcement thread: <https://studio.boardgamearena.com/forum/viewtopic.php?f=12&t=45248>. The wiki
page is superseded by the `modernize-bga-game-project` skill, which is the authority where the two
differ. Sections 13 to 17 are the old -> new lookup tables; section 18 is the skill's ordered
procedure. Rows without a tag come from the wiki; *(modernize skill)* marks what the skill adds or
corrects.

| Old file | New | Notes |
|---|---|---|
| `gameinfos.inc.php` (`$gameinfos`) | `gameinfos.jsonc` *(modernize skill)* | Once the PHP file is gone, remove the top-level keys now held by the Game Metadata Manager: `designer`, `artist`, `year`, `presentation`, `tags`, `gamepanel_page_warning`, `custom_buy_button`, `complexity`, `strategy`, `luck`, `diplomacy`, `is_beta`; the removed sandbox settings `is_sandbox`, `turnControl`, `enable_3d`; and the nested `game_interface_width.max` (keep `min`, `autoscale`). The wiki's shorter key list and its "file is still there" statement are outdated. Optional flag `exception_on_warning` *(wiki, PHP syntax only)* |
| `gameoptions.inc.php` (`$game_options`, `$game_preferences`) | `gameoptions.jsonc` + `gamepreferences.jsonc` *(modernize skill)* | One PHP file becomes two JSONC files. `gamepreferences.jsonc` must always exist: `{}` when there are no preferences (never `[]`, `null`, empty or missing). The name is not `userpreferences.jsonc`. *(wiki)* route: the build shows a deprecation warning and "Reload game options configuration" generates the JSON to paste in (the wiki names the files `.json`) |
| `stats.inc.php` (`$stats_type`) | `stats.jsonc` *(modernize skill)* | *(wiki)* "Reload statistics configuration" generates the JSON; then delete the PHP file |
| `material.inc.php` | delete if it holds only comments; otherwise `modules/php/material.inc.php` *(modernize skill)* | Stays a PHP file of `$this->x = ...` assignments (not JSON, not constants). `require` it (not `require_once`) in the game constructor **before** `parent::__construct()`, and declare a public typed property for every entry. Must be done before the game class is namespaced. *(wiki)* alternative: define material in PHP classes |
| `<gamename>.game.php` | `modules/php/Game.php` | Class `Bga\Games\<GameName>\Game`, see below |
| Helper classes loaded with `require`/`include` or a custom autoloader | `modules/php/<Sub>/<Class>.php` in namespace `Bga\Games\<GameName>\<Sub>` *(modernize skill)* | Framework autoloading maps the namespace to `modules/php/`. One class/interface/trait/enum per file, case-exact. Data files such as the material include are not autoloaded and keep their explicit `require` |
| `<gamename>.action.php` | removed | Auto-wired `act*` methods; delete the file only when every endpoint is migrated |
| `<gamename>.view.php`, `<gamename>_<gamename>.tpl` | removed (optional, no longer generated) | Build DOM in JS. Both files are deleted at the end of the skill's step; an empty leftover does not count |
| `jstpl_*` template strings (in the `.tpl` or JS) | JS template literals *(modernize skill)* | Used once: inline at the call site. Used several times: one function returning the literal. Unused: delete |
| `states.inc.php` | `modules/php/States/` (one class per state) | States 1 and 99 are supplied by the framework: remove their entries and make `setupNewGame` **return** state 1's former destination (id, id constant or state class name) *(modernize skill)*. Delete the file once `$machinestates` is empty and no other code in it is used. If you keep the file, build it with `GameStateBuilder` |
| Fonts in `img/` | root `fonts/` folder *(modernize skill)* | `.otf`, `.ttf`, `.woff`, `.woff2`; the framework scans the root of `fonts/`, preloads the files and declares font faces from the filenames |
| Sounds in `img/` | root `sounds/` folder *(modernize skill)* | `.mp3`, `.ogg` or both (one is enough); loaded automatically, played by filename without extension |
| `<gamename>.js` | `modules/js/Game.js` | `export class Game` with **no base class**; the constructor receives `bga` *(modernize skill)*. Not "no dojo": `dojo` and `ebg/counter` stay available without imports, and inherited `gameui` members are reached through `this.bga.gameui` (section 15). The wiki notes converting an old file is hard and old files still work |
| CSS `@import url(../../../css/csslayer.css);` | delete | BGA base CSS is included automatically |
| - | `_ide_helper.php`, `bga-framework.d.ts` | Helper files in every project folder. Refresh both (right-click > Download File) before any modernization: they are the reference for names and signatures *(modernize skill)* |

### Converting the game class

*(modernize skill: `bga-namespaced-game`, `bga-new-table`, `bga-strict-types`)* The skill splits what
the wiki presents as one conversion into separate steps; details in section 18.

1. Migrate `material.inc.php` first (blocking prerequisite while the root file exists).
2. Move `<gamename>.game.php` to `modules/php/Game.php`, keeping the header. Add the namespace after any existing `declare` and before the imports:
   ```php
   namespace Bga\Games\<YourGameName>;

   use Bga\GameFramework\Table;

   class Game extends Table { /* existing implementation */ }
   ```
3. Remove `require_once APP_GAMEMODULE_PATH . "module/table/table.game.php";`.
4. Rename the class to `Game` and update every reference to the old class name. Do not leave a root forwarding file or a class alias.
5. Formerly global unqualified classes now resolve inside the namespace: add `use` lines or a leading `\` (`\Exception`, `\DateTime`, legacy helpers). Free functions and extra classes declared in the moved file become namespaced too.
6. Fix relative `include`/`require` paths and `__DIR__` uses (the file is two directories deeper); the material include becomes `require __DIR__ . '/material.inc.php';`.
7. Classes in the same namespace under `modules/php` are autoloaded.
8. Delete your `getGameName()` **override** (the base class provides it; calls to it stay valid).
9. Replace `self::` with `$this->` only for non-static instance methods and properties. Keep `self::CONSTANT`, `self::$staticProp`, `self::class` and real static methods: no global search and replace.
10. `declare(strict_types=1);` is **not** added by the move. It is a later step that needs `modules/php/Game.php`, covers game logic files (Game, state classes, helpers, traits) and **excludes** every `*.inc.php`, the action and view files and vendor code. The wiki's "add it to all PHP files" is too broad. Fix the resulting type errors with explicit casts at the boundaries (section 17).

### Converting states

*(modernize skill)* Needs the namespaced `modules/php/Game.php` and auto-wired actions with
`<gamename>.action.php` deleted. Create a class under `modules/php/States/` for each state except 1
and 99, preserving the numeric id, the type and the old state name (`name:` when the class name
differs, so JS callbacks keep working). `st*` becomes `onEnteringState`, `arg*` becomes `getArgs`,
player actions become `act*` methods with `#[PossibleAction]`, and the state's branch of
`zombieTurn` becomes `zombie(int $playerId)`. Move the bodies, do not leave one-line forwards to
`Game`. State classes always declare strict types. Docs: wiki "State classes: State directory";
procedure in section 18 (steps 21 to 23).

### Converting actions

Auto-wired actions must be named `act...`. *(modernize skill)* Parameters take native PHP types
derived from the old `getArg` type (table in section 18, step 18); an endpoint that had no server
`checkAction` gets `#[CheckAction(false)]`; `possibleactions` and every JS `performAction` call are
renamed to match; `.action.php` is deleted when nothing is left in it.

*(wiki)* Renaming actions is risky on a live game: real-time players keep calling old names until
they refresh. Either keep duplicates on the PHP side for one deploy or deploy when no real-time
table is running. The skill does not cover live deployment and tells the agent not to leave legacy
aliases, so the temporary duplicate is your own decision (section 19).

If `.action.php` / `.view.php` are kept for now: `$g_user` and direct DB functions are forbidden
there. Use `$this->getCurrentPlayerId()` (added to those classes) instead of `$g_user->get_id()`,
and go through the game object for DB access (`$this->game->DbQuery(...)` etc.).

### Converting view/template

Build the page in `setup()`, before any DOM lookup, stock, counter or listener that depends on it:

```js
this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
  <span>${_('My translated text')}</span>
  <div id="player-tables"></div>`);
```

*(modernize skill)* Repeated blocks come from an array with `map(...).join('')` (see section 18,
step 14). Do not copy `{OVERALL_GAME_HEADER}` / `{OVERALL_GAME_FOOTER}`. `<script>` tags inserted
this way do not run: move their logic into the game JS. Values the view computed in PHP must come
from `gamedatas` without exposing private data.

---

## 14. Migration guide: PHP API old -> new

**Service prefix.** *(modernize skill)* The skill and the stub deprecation messages write every
service as `$this->bga-><service>`, so this table does too. `api-signatures.md` A1 shows that
`notify`, `globals`, `legacy`, `tableOptions`, `userPreferences`, `tableStats`, `playerStats`,
`deckFactory`, `counterFactory`, `playerScore` and `playerScoreAux` are also direct properties
(`$this->tableOptions`, as the wiki writes them), while `db`, `data`, `logs`, `tournament` and
`itemManagerFactory` exist only under `$this->bga`. In a helper holding the game use
`$this->game->bga->...`.

| Old | New | Notes |
|---|---|---|
| `self::anything()` | `$this->anything()` | Static calls of instance methods are fatal in PHP 8. Only for instance members: keep `self::CONST`, `self::$static`, `self::class` and true static methods *(modernize skill)* |
| `class X extends Table` | `class Game extends \Bga\GameFramework\Table` | Unqualified `Table` deprecated. Also drop the `require_once ... table.game.php` bootstrap line |
| `Deck` | `\Bga\GameFramework\Components\Deck` | Declare the property: `public Deck $cards;` *(modernize skill)* |
| `$this->getNew('module.common.deck')` followed by `->init('card')` | `$this->bga->deckFactory->createDeck('card')` | `getNew` deprecated. One call replaces both lines; keep the same table name; create decks after `parent::__construct()`. Not for custom deck subclasses or non-deck `getNew` objects *(modernize skill)* |
| `class Foo extends APP_GameClass` / `APP_Object` | Prefer composition: pass `private Game $game` to the constructor. Minimum: `extends \APP_DbObject` | `APP_Object`/`APP_GameClass` may be removed; they add nothing over `APP_DbObject` |
| `$this->notifyAllPlayers(...)` | `$this->bga->notify->all(...)` | Same argument order (name, message, args) |
| `$this->notifyPlayer(...)` | `$this->bga->notify->player(...)` | Legacy `notifyPlayer('all', ...)` becomes `notify->all(...)`. The service applies decorators and treats `_private` / `_merge_private` args specially: check that an ordinary legacy field with that name is not reinterpreted *(modernize skill)* |
| Message string + args where one value must carry both | `new \Bga\GameFramework\NotificationMessage($message, $args)` | Then pass no separate non-empty args array (the service rejects it). For plain `notify` calls keep the message + args form *(modernize skill)* |
| Duplicated notification args (one raw, one for log formatting) | single arg | Handlers now get unmutated args |
| Repeated arg building | notification decorators | See notify docs |
| `$this->gamestate->state()` | `$this->gamestate->getCurrentMainState()` or `->getCurrentState(int $playerId)` | Returns a `GameState` object, not an array. `type` is a `StateType` enum: compare with `StateType::MULTIPLE_ACTIVE_PLAYER` or use `isMultiactiveState()`. `->toArray()` gives the old array shape (string `type`, as `zombieTurn` expects). Does **not** re-run the args method. *(modernize skill)* Property names: `name`, `type`, `description`, `descriptionMyTurn`, `action`, `possibleActions`, `transitions`, `updateGameProgression`, `initialPrivate`; `->type->value` is the legacy string. `->args` is the **name** of the args function, not the computed args: keep the legacy `state()` call where the code needs computed `args`, `active_player` or other runtime fields |
| `$this->gamestate->state_id()` | `$this->gamestate->getCurrentMainStateId()` or `->getCurrentStateId(int $playerId)` | |
| `$this->gamestate->getPrivateState($playerId)` | `$this->gamestate->getCurrentState($playerId)` | |
| `$this->gamestate->states` | `getCurrentMainState()` / `getCurrentState(int $playerId)` | |
| `$this->gamestate->isMutiactiveState()` (typo) | `$this->gamestate->isMultiactiveState()` | |
| `$this->getActivePlayerName()` | `$this->getPlayerNameById($activePlayerId)` | `$activePlayerId` as magic action parameter |
| `$this->getCurrentPlayerName()` | `$this->getPlayerNameById($currentPlayerId)` | `$currentPlayerId` magic parameter |
| `$this->getCurrentPlayerColor()` | `$this->getPlayerColorById($currentPlayerId)` | |
| `$this->isAsync()` | `$this->bga->tableOptions->isTurnBased()` | `isAsync` means turn-based. Use the matching method, do not negate the other one |
| `$this->isRealtime()` | `$this->bga->tableOptions->isRealTime()` | |
| `$this->getGameLanguage()` | `$this->bga->tableOptions->getGameLanguage()` | Returns `?int`; keep null guards, do not turn "absent" into 0 *(modernize skill)* |
| Option via `initGameStateLabels` + `$this->getGameStateValue('opt')` or `$this->gamestate->table_globals[100]` | `$this->bga->tableOptions->get(int $optionId)` | Returns `?int`: write `?? <configured default>` (not `?:`, zero may be valid). Remove the option entries (and the commented template examples) from `initGameStateLabels`, but keep labels of real mutable game state. Replace `table_globals[...]` reads even when no label existed. Random-option resolution writes with `tableOptions->set($id, $value)`. The skill wraps each option in a typed helper (section 18, step 10) *(modernize skill)* |
| `getTableOptions()` / `getGameOptions()` (option **definitions**) | no direct replacement | Read selected values with `tableOptions->get`; do not rename one getter to the other or wrap it. Code that needs labels or the full definition list needs its own game-owned data *(modernize skill)* |
| `$this->player_preferences`, own preference table | `$this->bga->userPreferences->get($playerId, $prefCode) ?? $default` | Drop the table and its write path |
| `feException` | `\Bga\GameFramework\UserException`, `\Bga\GameFramework\SystemException` or `\Bga\GameFramework\VisibleSystemException` | Choose by intent. In `zombieTurn` the skill prescribes `VisibleSystemException`. The new constructors take only the message (string or `NotificationMessage`): drop legacy numeric flags. The inheritance chain differs, so review `catch` clauses *(modernize skill)* |
| `BgaUserException` | `\Bga\GameFramework\UserException` | Accepts parameterised messages like notify |
| `BgaSystemException` | `\Bga\GameFramework\SystemException` | |
| `BgaVisibleSystemException` | `\Bga\GameFramework\VisibleSystemException` | |
| `FEX_NOCODE` | remove | No error codes needed |
| `totranslate('...')` | `clienttranslate('...')` in PHP game logic | In the JSONC config files the wrapper is removed altogether and the bare literal stays *(modernize skill)* |
| `$this->_('...')` / `self::_('...')` for plain strings | `clienttranslate('...')` | Not inside legacy `view.php` or `action.php`. Parameterised strings must go through notify or `UserException`; anything else moves to JS |
| `sprintf($this->_('You must choose %s cards'), $n)` in an exception | `new UserException(new NotificationMessage(clienttranslate('You must choose ${count} cards'), ['count' => $n]))` | Single-quoted literal so PHP does not interpolate `${...}`. `%02d`-style formatting and plurals are not reproduced by placeholders. Only migrate text that was already translatable *(modernize skill)* |
| `initStat('table', $name, $v)` | `$this->bga->tableStats->init($name, $v)` | *(modernize skill)* |
| `initStat('player', $name, $v)` | `$this->bga->playerStats->init($name, $v)` | Initialises **all** players once, after players exist. The third parameter is `bool $updateTableStat`, not a player id |
| `getStat($name)` / `getStat($name, $playerId)` | `tableStats->get($name)` / `playerStats->get($name, $playerId)` | Typed `int\|float\|bool` results: review string comparisons |
| `setStat($v, $name)` / `setStat($v, $name, $playerId)` | `tableStats->set($name, $v)` / `playerStats->set($name, $v, $playerId)` | **Name first** in the new API |
| `incStat($d, $name)` / `incStat($d, $name, $playerId)` | `tableStats->inc($name, $d)` / `playerStats->inc($name, $d, $playerId)` | Name first. The legacy fourth parameter is not the new `updateTableStat` flag. Incrementing a boolean stat is unsupported |
| `$this-><action>Legacy(...)` + manual JSON decode | `$this->legacy-><action>(...)` | Getters return decoded values |
| Custom tables for misc values; numeric-only globals | `$this->bga->globals` (`set`, `get`, `delete`) | Any type |
| SQL updates of `player_score` / `player_score_aux` + score notifications | `$this->bga->playerScore`, `$this->bga->playerScoreAux` counters: `set($playerId, $value, $msg)`, `inc($playerId, $delta, $msg)`, `setAll($value, $msg)` | Two valid routes. *(wiki)* let the counter notify (omit `$msg`: an empty `NotificationMessage` is sent and the panel updates) and remove the manual panel-score notifications. *(modernize skill)* behaviour-preserving route: pass an explicit `null` so no automatic notification is sent, and keep the existing notifications and front-end updates. Do not mix counter writes with leftover direct SQL writes (the counter caches). The INSERT that creates the player row stays SQL |
| Hand-rolled counters | `PlayerCounter` / `TableCounter` classes | |
| `mysql_fetch_assoc` loop over `DbQuery($sql)`; `->fetch_assoc()`, `->num_rows` | `foreach ($this->bga->db->getObjectList($sql) as $row)`; `count(...)` / `!empty(...)` of the same list | Deprecated. Other shapes in the next rows. A single legacy fetch from a multi-row query is **not** `getObject` (it throws on several rows): read the list and take the first row *(modernize skill)* |
| `DbQuery($sql)` (INSERT / UPDATE / DELETE / REPLACE) | `$this->bga->db->execute($sql, $params)` | Returns `void`. Bind values (`:name` with a map, or `?` with a zero-indexed list) and drop manual quoting and `escapeStringForDB()` *(modernize skill)* |
| `getUniqueValueFromDB` | `db->getValue($sql, $params)` | One column, at most one row; `?string` result |
| `getObjectFromDB` | `db->getObject($sql, $params)` | `null` when no row; fails on several rows |
| `getObjectListFromDB($sql)` / `($sql, true)` | `db->getObjectList` / `db->getSingleValueList` | |
| `getCollectionFromDB($sql)` / `($sql, true)` | `db->getCollection` / `db->getSingleValueCollection` | Keyed by the first column; duplicates overwrite |
| `DbGetLastId()` / `DbAffectedRow()` | `db->getLastInsertId()` / `db->getNumAffectedRows()` | Read immediately after the matching write |
| Any of the above on `player`, `global`, `stats` (framework tables) or with `FOR UPDATE` | dedicated framework API, or keep the legacy call | The `db` service rejects these. `getNonEmpty*` and `getDoubleKeyCollectionFromDB` have no named replacement: preserve the failure or the nested key shape by hand *(modernize skill)* |
| `player_avatar`, `player_canal` in the `setupNewGame` INSERT into `player` | remove both columns and their values from every VALUES tuple | *(modernize skill)* |
| `getGameName()` override | delete the override | Calls to the inherited method stay valid |
| `$g_user->get_id()` in action/view | `$this->getCurrentPlayerId()` | |
| Array state definitions in `states.inc.php` | State classes, or `GameStateBuilder` | |
| `$this->getArg('x', AT_...)` in `action.php` | typed parameter of the `act*` method, plus an `Actions\Types\*Param` attribute only when it adds something | Full `AT_*` mapping in section 18, step 18 *(modernize skill)* |
| `$this->checkAction('x')` at the top of an action | automatic for `act*` methods | Remove the manual call; add `#[CheckAction(false)]` when the old endpoint had no server check *(modernize skill)* |
| `getActivePlayerId()` / `getCurrentPlayerId()` inside an action (string results) | injected `int $activePlayerId` / `int $currentPlayerId` parameters | Ints, never sent by the client; injected only on framework-dispatched callbacks, so pass them explicitly on internal calls. `$activePlayerId` only in single-active-player states *(modernize skill)* |
| Zombie = pass (`zombiePass`) | Zombie plays randomly (recommended); set "Zombie Mode level" in metadata | With state classes: `zombie(int $playerId, array $args)` picks with `$this->getRandomZombieChoice($legalValues)` and calls the existing `act*` method (section 18, step 25) *(modernize skill)* |
| `setupPreferences()` reading `<select>` values (JS) | `onGameUserPreferenceChanged` | |
| `forceReload: true` on a preference only to apply `cssPref` | remove | `cssPref` applies instantly |

---

## 15. Migration guide: JS API old -> new

| Old | New | Notes |
|---|---|---|
| `this.ajaxcall(...)` + `this.checkAction(...)` | `this.bgaPerformAction(...)`, now `this.bga.actions.performAction(action, args, params)` | Mind the 3rd parameter when the old call had no `checkAction`. Rejection value is now `{ message, args }`, not a bare message. *(modernize skill)* `params` defaults to `{ lock: true, checkAction: true, checkPossibleActions: false, ignoreDefaultErrorHandler: false }` and is not part of the payload. Old guard `checkAction` -> `checkAction: true` and delete the guard; only `checkPossibleActions` -> `{ checkAction: false, checkPossibleActions: true }`; no guard -> both `false`. Old `lock: true` in the args -> `params.lock: true` and drop it from the payload; no lock -> `lock: false`. Special lock values (`'table'`, `'player'`) have no established equivalent: keep that call. No success payload is passed to `then`; the call returns `undefined` when a client check blocks it, so do not chain `.then`/`.catch` unconditionally. There is no `this.bga.performAction` |
| `this.checkAction(action, nomessage)` | `this.bga.actions.checkAction(action, nomessage)` | |
| `this.checkPossibleActions(action)` | `this.bga.actions.checkPossibleActions(action)` | |
| `this.isSpectator` | `this.bga.players.isCurrentPlayerSpectator()` | |
| `this.isCurrentPlayerActive()` | `this.bga.players.isCurrentPlayerActive()` | |
| `this.isPlayerActive(id)` | `this.bga.players.isPlayerActive(id)` | |
| `this.getActivePlayers()` | `this.bga.players.getActivePlayerIds()` | |
| `this.getActivePlayerId()` | `this.bga.players.getActivePlayerId()` | |
| `this.getFormattedPlayerName(...)` | `this.bga.players.getFormattedPlayerName(...)` | |
| `this.addAutomataPlayerPanel(...)` / hand-made bot panel | `this.bga.playerPanels.addAutomataPlayerPanel(...)` | The wiki and the stub's deprecation note say `this.bga.players`, but the stub declares the method on `PlayerPanels` (`api-signatures.md` B9, B14) |
| `this.on_client_state` | `this.bga.states.isOnClientState()` | |
| `this.setClientState(name, args)` | `this.bga.states.setClientState(name, args)` | |
| `this.restoreServerGameState()` | `this.bga.states.restoreServerGameState()` | |
| `this.updatePageTitle()` / editing the title div | `this.bga.statusBar.setTitle(title, args)` | Substitutes `${actplayer}`, `${you}`, ... |
| `this.removeActionButtons()` | `this.bga.statusBar.removeActionButtons()` | |
| `this.addActionButton(id, label, handler, ...)` | `this.bga.statusBar.addActionButton(label, callback, options)` | Parameters changed; options cover colour, confirm pop-in and auto-click timer, so drop manual `setActionTimer`/confirm code |
| `this.statusBar.*` | `this.bga.statusBar.*` | |
| `this.showMoveUnauthorized()` | `this.bga.dialogs.showMoveUnauthorized()` | |
| `this.showMessage(msg, type)` | `this.bga.dialogs.showMessage(msg, type)` | |
| `this.confirmationDialog(text, cb, cbCancel)` | `this.bga.dialogs.confirmation(text)` | Returns a Promise |
| `this.multipleChoiceDialog(text, choices, cb)` | `this.bga.dialogs.multipleChoice(text, choices)` | Returns a Promise |
| `this.dontPreloadImage(img)` | `this.bga.images.dontPreloadImage(img)` / `dontPreloadImages([...])` | |
| `this.ensureSpecificGameImageLoading(list)` | `this.bga.images.preloadImage(img)` / `preloadImages([...])` | |
| `g_gamethemeurl + 'img/x'` | `this.bga.images.getImgUrl('x')` | New call per the Cookbook |
| `this.getGameAreaElement()` | `this.bga.gameArea.getElement()` | |
| `this.addLastTurnBanner(msg, args)` | `this.bga.gameArea.addLastTurnBanner(msg, args)` | |
| `this.removeLastTurnBanner()` | `this.bga.gameArea.removeLastTurnBanner()` | |
| `this.addWinConditionBanner(msg, args)` | `this.bga.gameArea.addWinConditionBanner(msg, args)` | |
| `this.getPlayerPanelElement(id)` / `$('player_board_' + id)` | `this.bga.playerPanels.getElement(id)` | |
| `this.scoreCtrl[id]` | `this.bga.playerPanels.getScoreCounter(id)` | `getScoreCounterByNo(no)` only when the value really is a player number. The collection cannot be enumerated or assigned any more: loop over the player list *(modernize skill)* |
| `this.getGameUserPreference(id)`, `this.prefs[id].value` | `this.bga.userPreferences.get(id)` | Returns a number: adapt strict comparisons with strings *(modernize skill)* |
| `this.setGameUserPreference(id, value)`, writing to `this.prefs` or to the preference control | `this.bga.userPreferences.set(id, value)` | `set` triggers the framework change handling: do not also fire a manual on-change flow. Show/hide with `toggleVisibility(id, visible)` *(modernize skill)* |
| `dojo.subscribe(...)` per notification, `setSynchronous` durations | `this.bga.notifications.setupPromiseNotifications(...)` (was `this.bgaSetupPromiseNotifications`) | Handlers named `notif_*` are discovered automatically, should be `async`/return a Promise and wait as long as the old fixed duration did. A Promise-returning wait helper exists (fast-replay aware). *(modernize skill)* This is optional: the skill deliberately **keeps** `dojo.subscribe` in `setupNotifications` (only turning string handler names into arrows, section 16) and keeps `notifqueue.setSynchronous`, reached as `this.bga.gameui.notifqueue` after the ES6 step |
| Dojo animations with callbacks | `await this.bgaPlayDojoAnimation(anim)`; better: BgaAnimations library | |
| `this.instantaneousMode` | `this.bga.gameui.bgaAnimationsActive()` | **Inverted** meaning |
| Overriding `format_string_recursive` | define `bgaFormatText(log, args)` | Must `return { log, args };` on every path (not the formatted string) and must not call `format_string_recursive`, `this.inherited(arguments)` or the framework formatter (re-entry). Overrides that post-process the formatted string are not a simple rename. Required before the ES6 step *(modernize skill)* |
| `this.format_string_recursive` / `dojo.string.substitute` for translated templates | `this.bga.gameui.format_string` / `this.bga.gameui.format_string_recursive` | |
| `jstpl_*` strings + `this.format_block('jstpl_x', args)` | template literal, inline or in a function | Section 18, step 6 *(modernize skill)* |
| Sounds in `img/`, declared in the template or loaded with `this.bga.sounds.load(id, file)`, played with global `playSound(id)` | files in `sounds/`, `this.bga.sounds.play('<filename without extension>')` | No load call: `sounds.load` is deprecated and the folder is loaded automatically. The play id is the file stem, not the old alias. A `dontPreloadSounds` entry for a moved sound defeats the automatic loading. See Game.js docs, "Sounds" *(modernize skill)* |
| Inherited `gameui` member on `this` (`this.addTooltipHtml(...)`, `this.slideToObject(...)`, `this.notifqueue`, `this.player_id`, ...) | same member on `this.bga.gameui` once the class is `export class Game` | The new class does not extend `gameui`. Game-owned methods and fields stay on `this`; services already under `this.bga.<service>` do not gain a second `gameui`. A method defined on `Game` no longer overrides a `gameui` method. Pass `this.bga.gameui` to components that expect the framework object *(modernize skill)* |
| AMD `define([... "dojo", "ebg/counter", ...], declare("bgagame.x", ebg.core.gamegui, {...}))` | `export class Game { constructor(bga) { this.bga = bga; } setup(gamedatas) { ... } }` in `modules/js/Game.js` | No `extends`, no default export. Do not import `dojo` or `ebg/counter` (always available); load other libs with `importEsmLib` / `importDojoLibs`. Store `gamedatas` yourself if the code reads `this.gamedatas` *(modernize skill)* |
| Own countdown that auto-clicks a button | `autoclick` option of `this.bga.statusBar.addActionButton` | The skill asks before replacing these *(modernize skill)* |
| Hand-made stocks, animations, zoom | BGA JS libraries (BgaCards, BgaAnimations, ...) | |
| Game without dark-mode handling | theme data attribute on the page | See stylesheet docs, "Support of the Dark mode" |

---

## 16. Migration guide: dojo -> vanilla JS

Removing dojo is optional and never total: `dojo` stays available in ES6 games, and the skill's
`bga-replace-dojo` step keeps `dojo.subscribe`, the AMD bootstrap of a legacy file and every call
whose equivalence it cannot establish *(modernize skill)*.

| Dojo | Vanilla replacement | Notes |
|---|---|---|
| `dojo.byId("id")`, `$("id")` | `document.getElementById("id")` | Only when the argument is known to be a string (literal, template literal, proven string variable). `$()` also accepts a node: if the argument may be a node or its type is unknown, keep `$()` *(modernize skill)* |
| `dojo.query("sel")` | `document.querySelectorAll("sel")` / `document.querySelector("sel")` | NodeList chains become explicit loops |
| `dojo.connect(node, "onclick", this, "fn")` | `node?.addEventListener("click", event => this.fn(event))` | Event name loses the `on` prefix. Arrow callback, not an unbound method and not `.bind()`. Dojo falls back to `window` when the node is missing: do not reproduce that (`\|\| window`), use `?.` or a guard. `dojo.connect` on object methods or animations is not a DOM listener *(modernize skill)* |
| `dojo.disconnect(handle)` | keep the arrow in a variable and call `node.removeEventListener("click", thatArrow)` | Wiki also lists `handle.remove()`. The skill forbids adding an `AbortController` / `signal` for this *(modernize skill)* |
| `dojo.subscribe('x', this, 'notif_x')` in `setupNotifications` | `dojo.subscribe('x', notif => this.notif_x(notif))` | Kept on purpose; only the string handler name goes. Computed names: `(...args) => this[handlerName](...args)` *(modernize skill)* |
| `dojo.stopEvent(evt)` | `evt.preventDefault(); evt.stopPropagation();` | Not `stopImmediatePropagation` |
| `dojo.place(node, parent, "last")` | `parent.appendChild(node)`; for HTML strings `parent.insertAdjacentHTML('beforeend', html)` | Position table below. A non-HTML string first argument is the id of an existing node to **move** |
| `dojo.create("tag", props, parent)` | `document.createElement("tag")`, set props, `parent.appendChild(el)` | |
| `dojo.style(node, "color", "red")` | `node.style.color = "red"` | Dojo added `px` to bare numbers |
| `dojo.style(node, "color")` | `getComputedStyle(node).color` | `dojo.style(node, "left"/"width"/...)` returned **numbers in px**, not CSS strings |
| `dojo.attr` / `dojo.removeAttr` | `getAttribute` / `setAttribute` / `removeAttribute`, or the DOM property | `checked`, `disabled`, `value` are properties; a boolean attribute set to `'false'` is still set *(modernize skill)* |
| `dojo.hasClass(node, c)` | `node.classList.contains(c)` | |
| `dojo.addClass(node, c)` | `node.classList.add(c)` | Split `'a b'` first: `classList.add('a b')` throws *(modernize skill)* |
| `dojo.removeClass(node, c)` | `node.classList.remove(c)` | Same token rule; `dojo.toggleClass` -> `classList.toggle(c, force)` |
| `dojo.forEach(arr, fn)` | `arr.forEach(fn)` | |
| `dojo.map(arr, fn)` | `arr.map(fn)` | |
| `dojo.indexOf(arr, v)` | `arr.indexOf(v)` | |
| `dojo.fadeIn` / `dojo.fadeOut` etc. | BgaAnimations or CSS animations | The skill leaves animations, Deferreds, AJAX and geometry alone unless their full contract is verified |
| `dojo.hitch(this, "fn")`, `dojo.partial` | an arrow function | Wiki also allows `this.fn.bind(this)`; the skill prefers the arrow and tells the agent not to introduce `.bind()` |
| `dojo.destroy(node)` | `node?.remove()` | `dojo.empty(node)` -> `node.replaceChildren()` |
| `dojo.string.substitute(tpl, map)` | template literals | Not for translated strings containing variables; use the `format_string` helpers |
| `dojo.position(node)` | `node.getBoundingClientRect()` | `left, top, width, height` correspond to dojo's `x, y, w, h` |
| `dojo.clone(node)` | `node.cloneNode(true)` | Not in the wiki table; standard DOM |
| `this.inherited(arguments)` | no direct equivalent in `modules/js/Game.js` | The skill's `Game` class has no base class, so there is no `super`. In `format_string_recursive` the call is replaced by `return { log, args };` in `bgaFormatText`; other overrides of `gameui` methods need a documented hook or stay in the legacy file *(modernize skill)*. `super.method(...)` applies only to your own class hierarchies |

**Missing elements** *(modernize skill)*. Most dojo helpers silently do nothing when the node does
not exist; `document.getElementById('x').classList...` throws. Use `?.` for a single call, an
explicit `if (el)` guard for several operations or an assignment (assigning through `?.` is a
syntax error), and no guard where the old code also failed. Think of spectators, solo mode,
optional panels and teardown.

**`dojo.place(html, ref, position)` for HTML strings** *(modernize skill)*

| Position | Native |
|---|---|
| omitted, `'last'` | `ref.insertAdjacentHTML('beforeend', html)` |
| `'first'` | `ref.insertAdjacentHTML('afterbegin', html)` |
| `'before'` | `ref.insertAdjacentHTML('beforebegin', html)` |
| `'after'` | `ref.insertAdjacentHTML('afterend', html)` |
| `'only'` | `ref.replaceChildren();` then `'beforeend'` |
| `'replace'` | `ref.insertAdjacentHTML('beforebegin', html); ref.remove();` |
| number | index into `childNodes` (text nodes count): insert before that child, clamp below 0, append past the end |

- `dojo.place` returns the node; `insertAdjacentHTML` returns `undefined`. If the result is used, fetch the inserted node explicitly (not blindly `lastElementChild`).
- Existing nodes move with `appendChild`, `prepend`, `before`, `after`, `replaceWith`; never through `outerHTML` (loses listeners and identity). Do not rebuild a container's `innerHTML` to append.

---

## 17. PHP 8 pitfalls

Timeline: servers moved from PHP 7.4 to 8.2 (started 2023-12, complete 2024-08-09), then to 8.4
(Oct 2025). Games must run on **PHP 8.4** and may use its features.

| Pitfall | Symptom | Fix |
|---|---|---|
| `implode` argument order | TypeError | Separator first: `implode(', ', $array)` |
| Static call of a non-static method (`self::getUniqueValueFromDB()` etc.) | Fatal error | Use `$this->...` in instance methods |
| Framework call from your own **static** method (helper class extending `APP_DbObject`) | No `$this` | Keep a static reference to the game: set `self::$instance = $this;` in the game constructor and call `Game::$instance->...`; better, refactor to composition (inject the game object) |
| `"${var}"` string interpolation | Deprecation (8.2+) | Write `"{$var}"`; Rector rule `VariableInStringInterpolationFixerRector` automates it |
| `declare(strict_types=1)` in new templates | TypeErrors where strings were passed as ints; can surface as HTTP 500 on load | Cast DB values (`(int)`), type parameters properly. Strictness is per **calling** file; an included `*.inc.php` does not become strict *(modernize skill)* |
| `getActivePlayerId()` / `getCurrentPlayerId()` return strings (or null) | TypeError when passed to `giveExtraTime`, counters, stats, typed helpers under strict types | `(int) $this->getActivePlayerId()` on a path where a player is established; better, the injected `int $activePlayerId` / `int $currentPlayerId`. Do not cast a missing player to 0 *(modernize skill)* |
| `$this->bga->db->getValue()` and fetched rows are strings | TypeError, or strict `===` / `in_array(..., true)` comparisons that stop matching | Cast at the boundary: `(int) $this->bga->db->getValue($sql)` *(modernize skill)* |
| `(bool)` cast of a yes/no option stored as 1/2 | Always true | Compare with the enabled value: `=== 2` *(modernize skill)* |
| Blanket casts to silence TypeErrors | Invalid input becomes 0, null hides a missing value | Cast only where the source and the target contract are known; keep validation *(modernize skill)* |
| Implicitly nullable parameter `Foo $x = null` | Deprecation (8.4) | `?Foo $x = null` *(modernize skill)* |
| Undeclared (dynamic) properties, e.g. material entries or decks set in the constructor | Deprecation (8.2) | Declare typed properties (`public array $card_types;`, `public Deck $cards;`); no blanket `#[AllowDynamicProperties]` *(modernize skill)* |
| `null` passed to a non-nullable internal function parameter; lossy float-to-int conversion | Deprecation (8.1) | Fix where the intended fallback is clear *(modernize skill)* |
| Home-made `str_contains` / `str_starts_with` / `array_find` helpers | Redundant on 8.4 | Replace with the native function only after comparing argument order, case sensitivity and return values; write `\str_contains` if a namespaced helper has the same name *(modernize skill)* |
| Warnings ignored for years | Hidden bugs | `'exception_on_warning' => true` in game infos |
| Indexing a non-array, undefined array keys | Warnings/exceptions (e.g. "Undefined array key 100") | Initialise arrays; check keys |
| Notification / args functions returning non-arrays | `foreach()` / `count()` errors inside framework files | Always pass/return arrays |
| `==` between numeric-looking strings | Wrong equality | Use `===` |

```php
// static-instance workaround (legacy helper classes)
class Game extends \Bga\GameFramework\Table {
    public static ?Game $instance = null;
    public function __construct() { parent::__construct(); self::$instance = $this; }
}
class PlayerMgr extends \APP_DbObject {
    public static function maxScore(): int {
        return (int) Game::$instance->getUniqueValueFromDB(
            'SELECT MAX(player_score) FROM player WHERE player_eliminated = 0 AND player_zombie = 0');
    }
}
```

Rector usage (install, `rector.php`, dry run) is in `cookbook.md` section 16.6.

**MySQL strict mode** *(modernize skill)* is a separate topic from PHP `strict_types`: inserts that
omit a `NOT NULL` column without default, or write `''` into a numeric column, fail under strict SQL
mode. See section 18, step 19.

---

## 18. Modernization steps (official skill)

*(modernize skill)* Summary of BGA's `modernize-bga-game-project` skill (`SKILL.md` plus 25
reference files, as downloaded in December 2026). It is the authoritative migration procedure;
install notes are in section 11. Everything below is a summary of what the skill instructs:
**nothing here was run against a Studio project.**

### 18.1 How the skill works

- **First** refresh `_ide_helper.php` and `bga-framework.d.ts` in the game folder (right-click > Download File). They are the reference for names, namespaces and signatures. They are declarations only: never `require`, execute or edit them.
- **Lists by default.** "Modernize this project" only prints the 25 workflows. Work starts when you name workflows or explicitly say "run all".
- **Fixed order.** Selected workflows always run in the table order below, whatever order you named them in.
- **No silent scope growth.** If a required prerequisite is missing and its workflow was not selected, the dependent workflow is skipped and reported, not added.
- **State-class steps ask first.** When several states of a type remain, the skill asks "all, or which one first", even under "run all".
- **TypeScript projects.** If the game has `src/` with `.ts` files, the TS sources are edited and the project build regenerates the JS; generated JS is never patched.
- **Behaviour first.** Where equivalence cannot be shown, the legacy call stays and is reported. No new PHP traits, no forwarding files, class aliases or compatibility wrappers, no framework edits, no deploy.
- **Each step ends** with syntax/static checks and a status: completed, already satisfied, skipped (with the condition) or incomplete (with the blocker).
- BGA's own advice (section 11): one step at a time, review and commit after each.

### 18.2 Ordered step list

| # | Workflow | What it does | Blocking prerequisite |
|---|---|---|---|
| 1 | `mysql_fetch_assoc` | Raw result fetching -> `$this->bga->db` read methods | - |
| 2 | `bga-jsonc-files` | `gameinfos` / `gameoptions` / `stats` `.inc.php` -> JSONC | - |
| 3 | `bga-gameinfos-cleanup` | Remove deprecated game-info keys | `gameinfos.jsonc` exists **and** `gameinfos.inc.php` is gone (step 2) |
| 4 | `bga-fonts` | Fonts from `img/` to `fonts/` | - (skipped when `img/` has no fonts) |
| 5 | `bga-sounds` | Sounds from `img/` to `sounds/`, play by file stem | - (skipped when `img/` has no sounds) |
| 6 | `bga-jstpl` | `jstpl` templates -> template literals | - |
| 7 | `bga-default-states` | Drop states 1 and 99; `setupNewGame` returns the first state | - |
| 8 | `bga-material` | Delete or relocate `material.inc.php`, typed properties | - |
| 9 | `bga-new-table` | Namespaced `Table`, `Deck`, exceptions; `self::` -> `$this->`; `state()` reads; player INSERT | - |
| 10 | `bga-new-apis` | Stats, options, game mode, scores, notifications, SQL -> `$this->bga` services | - |
| 11 | `bga-server-translations` | `$this->_()` / `totranslate` -> `clienttranslate` / `NotificationMessage` | - |
| 12 | `bga-js` | `scoreCtrl`, `prefs`, `playSound`, `ajaxcall`, `format_string_recursive` -> `this.bga` APIs | - |
| 13 | `bga-replace-dojo` | Dojo DOM/utility calls -> native JS | - |
| 14 | `bga-remove-view-tpl` | Layout built in JS; delete `.view.php` and `.tpl` | - |
| 15 | `bga-namespaced-game` | `<gamename>.game.php` -> `modules/php/Game.php`, namespace, class `Game` | No root `material.inc.php` left (step 8) |
| 16 | `bga-autoload` | Manual `require` / custom autoloaders -> namespace-to-file autoloading | Namespaced `modules/php/Game.php` (step 15) |
| 17 | `bga-strict-types` | `declare(strict_types=1);` in game logic + casts | `modules/php/Game.php` exists (step 15) |
| 18 | `bga-autowired-actions` | `act*` methods with typed parameters; delete `.action.php` | - |
| 19 | `bga-mysql-strict-mode` | Schema defaults and SQL values valid under strict SQL mode | - |
| 20 | `bga-php8-code` | PHP 8.4 idioms: native functions, constructor promotion, deprecations | - |
| 21 | `bga-game-state-classes` | `game` states -> state classes | Step 15 done **and** step 18 done (`.action.php` gone) |
| 22 | `bga-active-player-state-classes` | `activeplayer` states -> state classes | Same |
| 23 | `bga-multi-active-player-state-classes` | `multipleactiveplayer` states and their `private` states -> state classes | Same |
| 24 | `bga-es6` | `<gamename>.js` -> `modules/js/Game.js`, `export class Game` | Step 12 satisfied: no `format_string_recursive` override left |
| 25 | `bga-zombie-random-move` | Skip-only zombies -> random legal move | Every game state, private states included, is a class (steps 21 to 23) |

Reading the prerequisites:

- A prerequisite is judged on the project's **actual state**, not on whether a step was "run": a half-done step does not satisfy it, and code that already complies does.
- `modules/php/material.inc.php` (the result of step 8) does not block step 15; neither does a game that never had material.
- Steps 21 to 23 are skipped when there is no `states.inc.php`.
- Everything else in the order is a recommendation, with these reasons: step 1 first so later PHP steps build on `$this->bga->db`; step 2 before 3 and 10 (option defaults come from the maintained config); 9 before 10 before 11 (imports and exceptions, then services, then `NotificationMessage`); 4, 5, 6, 12, 13 before 14 (consumers are modern before the template is deleted); 12 before 13; 17 after 9 to 16 and before 18; 18 before 19; 20 immediately before the state classes; 24 after the state classes; 25 last.
- After steps 18 and 21 to 23, recheck what earlier steps verified: strict types on injected int ids, JS `performAction` names and options, possible-action names.

### 18.3 Step summaries

**1. `mysql_fetch_assoc`**

- Pick the read method by how the result is used: all rows `getObjectList`; at most one row `getObject`; one scalar `getValue`; one column `getSingleValueList`; map keyed by first column `getCollection`; two-column map `getSingleValueCollection`; row count `count(getObjectList(...))`.
- Keep the SQL untouched (no added `ORDER BY`, `LIMIT 1`, `DISTINCT` to make a helper fit).

```php
// Before
$result = $this->DbQuery($sql);
while ($row = mysql_fetch_assoc($result)) { $this->processCard($row); }
// After
foreach ($this->bga->db->getObjectList($sql) as $row) { $this->processCard($row); }
```

- Pitfalls: `getObject` throws on several rows, so a single fetch from a multi-row query is not `getObject`; exhausted fetch gave `false`, the helpers give `null`; `$row` after a `foreach` keeps its last value; the service rejects `player`, `global`, `stats` and `FOR UPDATE`.

**2. `bga-jsonc-files`**

- File mapping: section 13. `material.inc.php` and `states.inc.php` have **no** JSONC form.
- Conversion rules: keep every comment (`#` becomes `//`), including commented-out examples rewritten in JSONC syntax; quote all keys, numeric ids too; never renumber ids; empty option/preference/stat maps are `{}` not `[]`; drop `clienttranslate()` / `totranslate()` wrappers and keep the literal; no trailing commas; no JSON round trip (it loses comments).

```jsonc
// gameoptions.jsonc
{
  "100": {
    "name": "Mode", // was clienttranslate('Mode')
    "values": {"1": {"name": "Standard"}},
    "default": 1
  }
}
```

- `gamepreferences.jsonc` always exists, `{}` at minimum.
- Pitfalls: `gameoptions.inc.php` feeds two files, check all its consumers before deleting; constants and runtime expressions in the PHP arrays must be resolved, not guessed; delete each PHP file once replaced (no fallback copy).

**3. `bga-gameinfos-cleanup`**

- Removes the keys listed in section 13 from `gameinfos.jsonc`, with the comments that only describe them, and `game_interface_width.max` (the object stays, even as `{}`).
- Pitfalls: skipped while `gameinfos.inc.php` exists or coexists; never edits `gameinfos.json` instead; only top-level keys; does not touch the Game Metadata Manager.

**4. `bga-fonts`**

- Move `.otf` / `.ttf` / `.woff` / `.woff2` from `img/` (subfolders included) to the **root** of `fonts/`; update CSS `url(...)` relative to the stylesheet's runtime location, JS, build and packaging rules.
- Pitfalls: the framework declares font faces from filenames, so a rename changes the inferred family; keep a custom `@font-face` that has aliases, weight or unicode ranges; filenames without spaces or special characters; keep the font licence file next to the fonts.

**5. `bga-sounds`**

```js
// Before: img/dice-roll.mp3
this.bga.sounds.load("roll", "dice-roll");
this.bga.sounds.play("roll");
// After: sounds/dice-roll.mp3
this.bga.sounds.play("dice-roll");
```

- `.mp3` only, `.ogg` only or both; no transcoding. Remove manual loading, injected `<audio>` tags and redundant `preloadSounds` calls.
- Pitfalls: the id is the destination filename without extension, trace alias maps and names built at runtime; remove `dontPreloadSounds` entries that block the moved files; root of `sounds/` only; keep `disableNextMoveSound()` calls.

**6. `bga-jstpl`**

```js
// Before
var jstpl_token = '<div id="token_${id}" class="token">${label}</div>';
this.addTooltipHtml(id, this.format_block("jstpl_token", { id, label }));
// After, single use: inline
this.addTooltipHtml(id, `<div id="token_${id}" class="token">${label}</div>`);
// After, several uses: one method
renderTokenTemplate({ id, label }) { return `<div id="token_${id}" class="token">${label}</div>`; }
```

- Pitfalls: count call sites in maintained source (a loop is one site); `format_block` may trim or resolve dotted paths; evaluate each argument once; escape literal backticks and `${`; this step does not delete the `.tpl` file.

**7. `bga-default-states`**

- Delete the entries that resolve to ids 1 and 99 (literal, constant or builder). Record state 1's destination first, usually `transitions['']`.

```php
// end of setupNewGame(), after all existing initialisation
return ST_FIRST_TURN;   // the former state-1 destination: id, id constant or TargetState::class
```

- Pitfalls: do not assume the first state is 2; every successful path of `setupNewGame` must return; keep transitions **to** 99 and the `stGameEnd` / `argGameEnd` methods; do not use `jumpToState` / `nextState` in setup; a state 1 or 99 with custom behaviour stays.

**8. `bga-material`**

- Comment-only file: delete it, add nothing.
- Otherwise move it to `modules/php/material.inc.php` unchanged and:

```php
public array $card_types;          // one public typed property per material entry
public function __construct()
{
    require __DIR__ . '/material.inc.php';   // from a root game file: '/modules/php/material.inc.php'
    parent::__construct();
}
```

- Pitfalls: `require`, not `require_once` (each instance needs it); before `parent::__construct()`; never at file scope or in `setupNewGame`; a `@property` PHPDoc is not enough; relative paths inside the file change; do not add a namespace to it.

**9. `bga-new-table`**

- `use Bga\GameFramework\Table;`, drop the `table.game.php` include and the `getGameName()` override.
- Decks: `public Deck $cards;` + `$this->cards = $this->bga->deckFactory->createDeck('card');` (replaces `getNew` + `init`).
- Exceptions: `Bga*Exception` -> namespaced classes; `feException` in `zombieTurn` -> `VisibleSystemException`.
- `self::method()` -> `$this->method()` for instance members only.
- `$this->gamestate->state()['name']` -> `$this->gamestate->getCurrentMainState()->name` (property map in section 14).
- Remove `player_avatar` and `player_canal` from the player INSERT.
- Remove uses of `getTableOptions()` / `getGameOptions()`.
- Pitfalls: `state()` stays where computed `args` or runtime fields are read; the `$state` array given to `zombieTurn` stays an array; enum versus string at payload boundaries; `catch` clauses for the new exception hierarchy; this step does not add a namespace or move the file.

**10. `bga-new-apis`**

- Stats, game mode, notifications and SQL: tables in section 14.
- Options: one typed helper per option, with the configured default.

```php
// option 100: 1 = No, 2 = Yes, default 1
public function isExpansionEnabled(): bool
{
    return ($this->bga->tableOptions->get(100) ?? 1) === 2;
}
```

- Scores: `$this->bga->playerScore->inc($playerId, $points, null);` with the explicit `null` so existing notifications are not doubled.
- Afterwards delete game helpers that became one-line wrappers of a service (not the option helpers).
- Pitfalls: `??` not `?:`; no `(bool)` cast of an option; `playerStats->init` is for all players, once; stat name comes first in `set` / `inc`; conditional or bulk score SQL must keep its target set; keep labels of real mutable game state in `initGameStateLabels`.

**11. `bga-server-translations`**

```php
// fixed message
throw new UserException(clienttranslate('You cannot play this card'));
// message with arguments
throw new UserException(new NotificationMessage(
    clienttranslate('You must choose ${count} cards'),
    ['count' => $count],
));
```

- For `notify` calls keep the plain `clienttranslate('${player_name} ...')` message plus the args array; `NotificationMessage` only where one value must carry both.
- Pitfalls: only text that was already translatable (no new markers); action and view files are out of scope; single-quoted literals; keep `i18n` argument lists; whole sentences, not fragments joined around data.

**12. `bga-js`**

- `scoreCtrl`, `prefs`, `playSound`, `ajaxcall` and `format_string_recursive`: rows in section 15.

```js
// Before
if (!this.checkAction('playCard')) { return; }
this.ajaxcall(`/${this.game_name}/${this.game_name}/playCard.html`, { card_id: cardId, lock: true }, this, () => {});
// After
this.bga.actions.performAction('playCard', { card_id: cardId },
    { lock: true, checkAction: true, checkPossibleActions: false });
```

- Pitfalls: `checkAction: true` is the default and also tests activity and interface lock, so an action that had no guard (undo, out-of-turn, preference-like) needs it set to `false`; `lock` defaults to `true`; arguments are evaluated before the check runs, so a denied action must not have side effects while building them; an "anycase" callback ran on success and failure but not when the guard blocked the call.
- Ends by offering (not doing) the native `autoclick` button option where the game has its own countdown buttons.

**13. `bga-replace-dojo`**

- Table and rules in section 16. Kept on purpose: `dojo.subscribe` (with arrow callbacks), the AMD `define` / `declare` bootstrap, `$()` calls whose argument may be a node, and anything unverified.
- Pitfalls: missing-element exceptions; `classList.add('a b')`; the `window` fallback of `dojo.connect`; the return value of `dojo.place`; implicit returns when shortening arrow bodies whose result is used (promise chains, `map`).

**14. `bga-remove-view-tpl`**

```js
const areas = [
    { id: 'draw-pile', label: _('Draw pile') },
    { id: 'discard-pile', label: _('Discard pile') },
];
this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
    <div id="card-areas">
        ${areas.map(area => `
            <section id="${area.id}" class="card-area"><h3>${area.label}</h3></section>
        `).join('')}
    </div>`);
```

- Repeated blocks, even hard-coded ones, come from an array with `map().join('')` (always join with `''`). Player blocks use the real ordered player list.
- Converts any remaining `jstpl` on the way, then deletes both the `.view.php` and the `.tpl`.
- Pitfalls: keep ids, classes and order so CSS and listeners still match; PHP-assigned template variables must come from `gamedatas` without leaking private data; inline `<script>` blocks move into the game JS; escape user-controlled text as before; do not duplicate containers on refresh.

**15. `bga-namespaced-game`**

- Steps and snippet: section 13, "Converting the game class".
- Pitfalls: unqualified global classes need `\` or `use`; namespaces are per file, included legacy files do not inherit it; include paths are two levels deeper; update build and packaging references to the old file; no root forwarding file; `strict_types` is not added here.

**16. `bga-autoload`**

| Symbol | File |
|---|---|
| `Bga\Games\MyGame\Helpers\DeckHelper` | `modules/php/Helpers/DeckHelper.php` |
| `Bga\Games\MyGame\Traits\ScoringTrait` | `modules/php/Traits/ScoringTrait.php` |

- Move and namespace each class-like symbol, split multi-class files, replace the `require` with a `use`, then remove custom `spl_autoload_register` loaders and classmaps.
- Pitfalls: case must match on the server's filesystem; free functions, constants and side effects are **not** autoloaded; the material `require` stays; no Composer autoloader or own loader; class names stored in the database or built from strings need attention.

**17. `bga-strict-types`**

- Add one `declare(strict_types=1);` after the header and before the namespace in each game logic file. Excluded: all `*.inc.php`, action and view files, vendor code, stubs.

```php
$count = (int) $this->bga->db->getValue($sql);
$this->giveExtraTime((int) $this->getActivePlayerId());
```

- Pitfalls: rows in section 17. Audit every file in scope, not only edited lines; `php -l` does not find type mismatches, use static analysis or the editor diagnostics against `_ide_helper.php`.

**18. `bga-autowired-actions`**

| Legacy `getArg` type | New parameter |
|---|---|
| `AT_int` | `int` (`#[IntParam(min: .., max: ..)]` only for existing bounds) |
| `AT_posint` | `#[IntParam(min: 0)] int` (zero was accepted) |
| `AT_float` | `float` (`#[FloatParam(...)]` for bounds) |
| `AT_bool` | `bool` |
| `AT_enum` | `#[StringParam(enum: [...])] string`; `int` + explicit check for integer sets |
| `AT_alphanum` | `#[StringParam(alphanum: true)] string` |
| `AT_alphanum_dash` | `#[StringParam(alphanum_dash: true)] string` |
| `AT_numberlist` | `#[IntArrayParam] array`, and change how the client sends the list |
| `AT_base64` | `#[StringParam(base64: true)] string` |
| `AT_json` | `#[JsonParam] array` (do not decode again in the body) |

```php
// Legacy controller
$card_id = $this->getArg('card_id', AT_posint, true);
$confirmed = $this->getArg('confirmed', AT_bool, false, false);
$this->game->playCard($card_id, $confirmed);
// Auto-wired
public function actPlayCard(#[IntParam(min: 0)] int $card_id, bool $confirmed = false): void { ... }
// when the player is needed, add an injected parameter: int $activePlayerId or int $currentPlayerId
```

- Attributes live in `Bga\GameFramework\Actions\Types`. Omit one that adds nothing (`#[IntParam] int $x` is just `int $x`; no `name:` equal to the parameter name).
- Server check: automatic for `act*`, under the new name; remove the manual `checkAction`. An endpoint that had none gets `#[CheckAction(false)]` (`Bga\GameFramework\Actions\CheckAction`).
- Rename in step: `possibleactions` in `states.inc.php`, `#[PossibleAction]` in state classes, every JS `performAction` name. Then delete `.action.php`.
- `getCurrentPlayerName()` -> `$this->getPlayerNameById($currentPlayerId)`; same for the active player.
- Pitfalls: injected ids are ints where the getters gave strings (strict comparisons, `in_array` strict, array keys); no int -> string -> int round trips; do not send `currentPlayerId`, `activePlayerId` or `args` from JS, they are reserved names; `$activePlayerId` is wrong in multi-active states; no `LegacyParam` or custom compatibility attribute; this step does not require a namespaced `Game.php`.

**19. `bga-mysql-strict-mode`**

```sql
-- Before: relied on '' being coerced to 0
INSERT INTO card (card_type, card_type_arg, card_location, card_location_arg) VALUES ('example', 1, 'deck', '');
-- After
INSERT INTO card (card_type, card_type_arg, card_location, card_location_arg) VALUES ('example', 1, 'deck', 0);
```

- For each table compare every write path with nullability and defaults. Fix by supplying the value, by adding a default that is true for the whole game, or by making the column nullable when absence is a real state.
- Pitfalls: no `DEFAULT 0` / `DEFAULT ''` on every column; no `INSERT IGNORE`, no weakening of `sql_mode`, no swallowed exceptions; a quoted numeric string is fine, an empty string is not; schema changes go into `dbmodel.sql` **and** `upgradeTableDb` for tables already in play; this is unrelated to PHP `strict_types`.

**20. `bga-php8-code`**

- Native functions instead of home-made helpers; constructor property promotion for plain assignments; deprecation fixes (section 17); `?->`, `match`, native types, enums and `readonly` where they are provably equivalent.

```php
/** @param int[] $cardIds Ordered card IDs. */
public function __construct(private array $cardIds) {}
```

- Pitfalls: move the old property comment into the constructor `@param`; no promotion when the constructor validates or normalises the value; `match` compares strictly, a loose `switch` may not convert; no implicit `readonly`; nothing newer than PHP 8.4.

**21 to 23. State classes (shared procedure)**

- One class per state in `modules/php/States/`, extending `Bga\GameFramework\States\GameState`, with `declare(strict_types=1);`. Keep the id, the type and the old name. Class shape and constructor: `backend-state-machine.md` and `api-signatures.md` A5.
- `st*` -> `onEnteringState`, `arg*` -> `getArgs`, actions -> `act*` with `#[PossibleAction]`. Move the code; `$this` for what the state owns, `$this->game` for shared game services. Helpers used by several states stay on `Game`.
- States 1 and 99 are never migrated. Remove each migrated entry from `$machinestates`; never leave an array entry and a class with the same id. Delete `states.inc.php` when the array is empty and the file holds no other used code.
- Destinations depend on the API:

| API | Accepts |
|---|---|
| `return` from `onEnteringState`, a dispatched `act*` or `zombie` | `Target::class` or a state id; redirects **after** the callback ends |
| `$this->gamestate->nextState('label')` | only a label of the current state's `transitions`; transitions **immediately** |
| `nextPrivateState($playerId, $dest)` | label, id or class |
| `setPlayerNonMultiactive($playerId, $dest)` | label, id, class or callable; still waits for the other players |
| `jumpToState($dest)` | id or class |

- Pitfalls: `nextState(Target::class)` is wrong (the argument is looked up as a label), so keep the label and its `transitions` entry or return the class instead; a returned class only redirects if it reaches the framework, so pass it up through helper calls and do not return from a `void` method; a return defers the transition, check code that ran after the old `nextState`; injected parameters are not supplied on internal calls; keep `99` as an integer; prune a transition only when no caller, shared helper or zombie path uses its label.

**21. `bga-game-state-classes`** (`StateType::GAME`): no active player, so no `$activePlayerId` injection; no `zombie` method.

**22. `bga-active-player-state-classes`** (`StateType::ACTIVE_PLAYER`): move the state's branch of `Game::zombieTurn` into `zombie(int $playerId)` unchanged; if nothing applied, leave the method empty (no invented pass).

**23. `bga-multi-active-player-state-classes`** (`StateType::MULTIPLE_ACTIVE_PLAYER` and `StateType::PRIVATE`; there is no `MULTI_ACTIVE_PLAYER` case)

- A master state and its private states migrate together; a private state shared with an unselected master keeps that master's references working.
- Private callbacks use the injected `int $playerId` / `int $playerNo` of the private state's owner; move a player with `nextPrivateState($playerId, Target::class)`.
- Pitfalls: a class returned from a private `onEnteringState` does not redirect, and a class returned from an action or `zombie` redirects the **main** state; never replace `setPlayerNonMultiactive` with a plain return (the table must still wait); private classes need `zombie` too; do not leak one player's private args.

**24. `bga-es6`**

```js
export class Game {
    constructor(bga) {
        this.bga = bga;
    }
    setup(gamedatas) {
        this.gamedatas = gamedatas;
    }
}
// inherited members become explicit
this.bga.gameui.addTooltipHtml(elementId, html);
this.bga.gameui.notifqueue.setSynchronous('cardPlayed', 500);
```

- Skipped when the interface already lives in `modules/js/Game.js`. The old `<gamename>.js` is deleted at the end.
- JS-only project: add this `jsconfig.json` if none exists (an existing one is left alone):

```json
{
    "compilerOptions": { "checkJs": true, "target": "ES2022", "module": "ESNext", "strict": false },
    "include": ["modules/js/**/*.js", "*.d.ts"]
}
```

- TypeScript project: sources in `src/ts/` with entry `src/ts/Game.ts`; Rollup (`rollup.config.mjs`, `@rollup/plugin-typescript`, output `modules/js/Game.js`, format `es`, `inlineDynamicImports: true`, `treeshake: false`); scripts `build:ts` = `rollup -c`, `watch:ts` = `rollup -c -w`, `build`, `watch`; `tsconfig.json` with `module: "ES2022"`, `moduleResolution: "bundler"`, including `*.d.ts` and `src/ts/**`. Official libraries load through `importEsmLib('bga-cards', '1.x')` with their `.d.ts` in the game root. Run `npx tsc --noEmit` as well: Rollup can succeed with type errors.
- Pitfalls: no `extends`, no default-only export; no field initialiser that uses `this.bga`; do not import `dojo` or `ebg/counter`; keep `setupNotifications` subscriptions and unofficial libraries as they are (same name as an official library does not mean same API); `notifqueue` is used through `this.bga.gameui` although the type stub does not declare it; an override of a `gameui` method stops working silently.

**25. `bga-zombie-random-move`**

```php
// zombie(int $playerId, array $args) in a state whose args list the playable card ids
$choices = array_values($args['playableCardsIds']);
if ($choices !== []) {
    $cardId = (int) $this->getRandomZombieChoice($choices);
    return $this->actPlayCard($cardId, $playerId, $args);
}
// keep the state's existing no-move handling here
```

- Take the legal moves from the injected `$args` or from the existing legal-move helper, then call the real `act*` method so validation, effects and notifications are the normal ones.
- A multi-active master that has private states keeps an **empty** `zombie`; the random move goes into the private states.
- Pitfalls: `getRandomZombieChoice` returns one value of the list (`array_keys` for an id-keyed map); guard the empty list, never fall back to id 0; pass `$playerId` and every other argument explicitly; no `getCurrentPlayerId()` / `getCurrentPlayerName()` (a zombie turn has no requesting player); do not also run the old skip after the action already moved on; states with a smarter zombie are left alone.

---

## 19. Unclear / verify

- **Nothing in sections 13 to 18 has been tested against a running Studio project.** The skill itself says it does not guarantee working code.
- **SFTP host and port.** Official page: `sftp.studio.boardgamearena.com`, port `22`. Wiki pages: `1.studio.boardgamearena.com`, port `2022` (stated emphatically). Use the official values first; if the connection fails, use whatever the welcome email states, then the wiki values.
- **Ignoring the helper files.** The official ignore list does not exclude `_ide_helper.php` / `bga-framework.d.ts`; the wiki's does. They are read-only on the server, so an upload attempt should be harmless or rejected - unverified. Adding them to `ignore` after the first download is the safe choice, but then "Download file" may need them temporarily removed from the list (the wiki hints at this for the first sync).
- **`watcher` and `remotefs.remote` keys** are documented for the Natizyskunk extension only.
- **"WireFerry"** is mentioned by name once in the wiki with no link or description.
- **PHP version typo.** The PHP 8 upgrade page says "upgrade to PHP 8.8 is complete ... can now use PHP 8.4-specific features"; every other page says 8.4. Treat as 8.4.
- **`exception_on_warning` in `gameinfos.jsonc`.** The skill settles that game infos move to `gameinfos.jsonc`, but the flag is documented in PHP array syntax only *(wiki)* and the skill does not mention it. Whether `"exception_on_warning": true` is honoured in the JSONC file is unverified.
- **`.json` or `.jsonc` for options, preferences and stats: settled as `.jsonc`.** Studio's generated skeleton (December 2026, both tutorial projects in this repo) contains `gameoptions.jsonc`, `gamepreferences.jsonc` and `stats.jsonc`, matching the skill. Where the wiki, stub comments or older passages in these reference files say `.json`, read `.jsonc`.
- **Renaming actions on a live game.** The wiki advises keeping the old PHP action names for one deploy because real-time players call them until they refresh; the skill tells the agent to leave no legacy aliases or forwarding endpoints and never discusses production tables. For a game in production the wiki's caution still looks necessary, but neither source confirms what happens to a stale client after `action.php` is deleted.
- **Score counters: notify or not.** The wiki removes the hand-written score notifications and lets `playerScore` notify; the skill passes `null` (no automatic notification) and keeps the old ones. Both agree with the signature in `api-signatures.md` A13 (default = empty `NotificationMessage`, `null` = none). Do not combine the default with a kept manual update, or the panel may be updated twice.
- **Promise notifications.** The wiki migrates `dojo.subscribe` + `setSynchronous` to `setupPromiseNotifications`; the skill keeps `dojo.subscribe` and `notifqueue` through all 25 steps and says not to convert them as part of the ES6 step. Whether BGA still recommends the promise API for migrated games is not stated in the skill.
- **`this.bga.gameui.notifqueue`.** Required by the skill's ES6 step; `bga-framework.d.ts` declares the `GameNotifQueue` class but no `notifqueue` property (`api-signatures.md`, "Things the stubs do NOT declare"). The skill acknowledges the gap and suggests a narrow type augmentation in TS projects.
- **`format_block` and `this.prefs`.** The skill tells the agent to check `format_block` in `bga-framework.d.ts`; the stub snapshot indexed in `api-signatures.md` declares neither `format_block` nor `prefs`. Legacy members that exist at runtime only, or a newer stub: unverified.
- **`addAutomataPlayerPanel` owner.** The wiki and the stub's deprecation note say `this.bga.players`; the stub declares the method on `PlayerPanels`. Section 15 follows the declaration. The skill is silent.
- **`GameState::toArray()`** *(wiki)* is declared in the stubs without documentation; the skill never uses it and converts field by field (`->type->value` for the legacy type string). Its exact output shape is unverified.
- **Removed game-info keys.** The skill's list (section 13) is longer than the wiki's and also removes `game_interface_width.max`, which the skill itself describes as "not necessarily deprecated" (removed on BGA's instruction).
- **`getNonEmptyObjectFromDB`, `getNonEmptyCollectionFromDB`, `getDoubleKeyCollectionFromDB`** have no replacement named by the skill or the stubs; the skill only says to preserve the failure / key shape.
- **`g_gamethemeurl` row** in section 15: the old global is common knowledge of legacy games, not named in the wiki or skill; the stubs mark it deprecated in favour of `this.bga.images.getImgUrl`.
- **Unit testing page (front-end)** and the content of the `create-bga-game-project` skill were not part of the sources for this file. The `modernize-bga-game-project` skill has been read in full (section 18).
- **Email in `ssh-keygen -C`** is just a label; the doc's sample address was obfuscated in the source copy.

---

## Sources

- https://doc.studio.boardgamearena.com/get-started/vscode-setup/
- https://doc.studio.boardgamearena.com/framework-documentation/ai-tooling/
- https://doc.studio.boardgamearena.com/assets/downloads/modernize-bga-game-project.zip (`SKILL.md` and 25 files in `references/`; tagged *(modernize skill)*)
- `api-signatures.md` in this folder (stub-derived signatures, used to arbitrate names)
- https://en.doc.boardgamearena.com/Setting_up_BGA_Development_environment_using_VSCode
- https://en.doc.boardgamearena.com/Tools_and_tips_of_BGA_Studio
- https://en.doc.boardgamearena.com/Using_AI_for_BGA_game_development
- https://en.doc.boardgamearena.com/BGA_Code_Sharing
- https://en.doc.boardgamearena.com/BGA_Studio_Migration_Guide
- https://en.doc.boardgamearena.com/PHP_8_upgrade
- https://en.doc.boardgamearena.com/Studio_FAQ
- https://en.doc.boardgamearena.com/I_wish_I_knew_this_when_I_started
- https://en.doc.boardgamearena.com/BGA_Studio_Cookbook (PHP migration with Rector)
- https://en.doc.boardgamearena.com/Using_Vue (stub page, no content)
