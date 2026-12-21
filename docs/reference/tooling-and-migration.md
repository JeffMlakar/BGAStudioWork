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
18. [Unclear / verify](#18-unclear--verify)
19. [Sources](#sources)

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

The two sources disagree on host and port; see section 18. The welcome email ("Welcome on BGA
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
- The migration guide's header says the up-to-date, AI-oriented migration documentation is the `modernize-bga-game-project` skill.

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
page is superseded by the `modernize-bga-game-project` skill but remains the readable list.

| Old file | New | Notes |
|---|---|---|
| `gameoptions.inc.php` | `gameoptions.json` + `gamepreferences.json` | Build shows a deprecation warning; press "Reload game options configuration" to have the JSON generated, save it into the two files, delete the PHP file |
| `<gamename>.game.php` | `modules/php/Game.php` | Namespaced class, see below |
| `<gamename>.action.php` | removed | Auto-wired `act*` methods |
| `<gamename>.view.php`, `<gamename>_<gamename>.tpl` | removed (optional, no longer generated) | Build DOM in JS |
| `gameinfos.inc.php` | still present (current docs/troubleshooting refer to `gameinfos.jsonc`) | Remove keys `designer`, `artist`, `year`, `presentation`, `tags`, `complexity`, `strategy`, `luck`, `diplomacy`, `is_beta` - now in the Game Metadata Manager. New optional flag `'exception_on_warning' => true` |
| `material.inc.php` | optional | Define material in PHP classes; if kept with a namespaced `Game.php`, move it under `modules/php` and include it explicitly |
| `states.inc.php` | `modules/php/States/` (one class per state) | States 1 and 99 need not be declared; delete the file once all states are classes. If you keep the file, build it with `GameStateBuilder` |
| `stats.inc.php` | `stats.json` | "Reload statistics configuration" generates the JSON; then delete the PHP file |
| `<gamename>.js` | `modules/js/Game.js` | ES6 class, no dojo; large API changes (section 15). The wiki notes converting an old file is hard and old files still work |
| CSS `@import url(../../../css/csslayer.css);` | delete | BGA base CSS is included automatically |
| - | `_ide_helper.php`, `bga-framework.d.ts` | New helper files in every project folder |

### Converting the game class

1. Move `<gamename>.game.php` to `modules/php/Game.php`.
2. Below the header add:
   ```php
   declare(strict_types=1);
   namespace Bga\Games\<YourGameName>;
   ```
3. Remove `require_once APP_GAMEMODULE_PATH . "module/table/table.game.php";`.
4. Rename the class to `Game` and extend the namespaced base: `class Game extends \Bga\GameFramework\Table`.
5. Add `use` lines for every non-namespaced class referenced (or prefix with `\`).
6. Fix relative `include`/`require` paths; move and include the material file if kept.
7. Classes in the same namespace under `modules/php` are autoloaded.
8. Delete `getGameName()` (unused; triggers a deprecation warning).
9. Replace every `self::` framework call with `$this->`; add `declare(strict_types=1);` to all PHP files and fix the resulting type errors (new projects are generated in strict mode).

### Converting states

Create a State class for each state (except 1 and 99 if those are still in `states.inc.php`), move
the definition into it and adapt the `st*`, `arg*`, `act*` and zombie functions. Docs: wiki "State
classes: State directory".

### Converting actions

Auto-wired actions must be named `act...`. Renaming actions is risky on a live game: real-time
players keep calling old names until they refresh. Either keep duplicates on the PHP side for one
deploy or deploy when no real-time table is running. When no pass-through remains, delete
`.action.php`.

If `.action.php` / `.view.php` are kept for now: `$g_user` and direct DB functions are forbidden
there. Use `$this->getCurrentPlayerId()` (added to those classes) instead of `$g_user->get_id()`,
and go through the game object for DB access (`$this->game->DbQuery(...)` etc.).

### Converting view/template

Build the page in `setup()`:

```js
this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
  <span>${_('My translated text')}</span>
  <div id="player-tables"></div>`);
```

---

## 14. Migration guide: PHP API old -> new

| Old | New | Notes |
|---|---|---|
| `self::anything()` | `$this->anything()` | Static calls of instance methods are fatal in PHP 8 |
| `class X extends Table` | `class Game extends \Bga\GameFramework\Table` | Unqualified `Table` deprecated |
| `Deck` | `\Bga\GameFramework\Components\Deck` | |
| `$this->getNew('module.common.deck')` (`getNew`) | `$this->deckFactory->createDeck(...)` | `getNew` deprecated |
| `class Foo extends APP_GameClass` / `APP_Object` | Prefer composition: pass `private Game $game` to the constructor. Minimum: `extends \APP_DbObject` | `APP_Object`/`APP_GameClass` may be removed; they add nothing over `APP_DbObject` |
| `$this->notifyAllPlayers(...)` | `$this->bga->notify->all(...)` | |
| `$this->notifyPlayer(...)` | `$this->bga->notify->player(...)` | |
| Duplicated notification args (one raw, one for log formatting) | single arg | Handlers now get unmutated args |
| Repeated arg building | notification decorators | See notify docs |
| `$this->gamestate->state()` | `$this->gamestate->getCurrentMainState()` or `->getCurrentState(int $playerId)` | Returns a `GameState` object, not an array. `type` is a `StateType` enum: compare with `StateType::MULTIPLE_ACTIVE_PLAYER` or use `isMultiactiveState()`. `->toArray()` gives the old array shape (string `type`, as `zombieTurn` expects). Does **not** re-run the args method |
| `$this->gamestate->state_id()` | `$this->gamestate->getCurrentMainStateId()` or `->getCurrentStateId(int $playerId)` | |
| `$this->gamestate->getPrivateState($playerId)` | `$this->gamestate->getCurrentState($playerId)` | |
| `$this->gamestate->states` | `getCurrentMainState()` / `getCurrentState(int $playerId)` | |
| `$this->gamestate->isMutiactiveState()` (typo) | `$this->gamestate->isMultiactiveState()` | |
| `$this->getActivePlayerName()` | `$this->getPlayerNameById($activePlayerId)` | `$activePlayerId` as magic action parameter |
| `$this->getCurrentPlayerName()` | `$this->getPlayerNameById($currentPlayerId)` | `$currentPlayerId` magic parameter |
| `$this->getCurrentPlayerColor()` | `$this->getPlayerColorById($currentPlayerId)` | |
| `$this->isAsync()` | `$this->tableOptions->isTurnBased()` | |
| `$this->isRealtime()` | `$this->tableOptions->isRealTime()` | |
| Option via `initGameStateLabels` + `$this->getGameStateValue('opt')` or `$this->gamestate->table_globals` | `$this->tableOptions->get(int $optionId)` | Remove option declarations from `initGameStateLabels` |
| `$this->player_preferences`, own preference table | `$this->userPreferences->get($playerId, $prefCode) ?? $default` | Drop the table and its write path |
| `feException` | `\Bga\GameFramework\UserException`, `\Bga\GameFramework\SystemException` or `\Bga\GameFramework\VisibleSystemException` | Choose by intent |
| `BgaUserException` | `\Bga\GameFramework\UserException` | Accepts parameterised messages like notify |
| `BgaSystemException` | `\Bga\GameFramework\SystemException` | |
| `BgaVisibleSystemException` | `\Bga\GameFramework\VisibleSystemException` | |
| `FEX_NOCODE` | remove | No error codes needed |
| `totranslate('...')` | `clienttranslate('...')` | |
| `$this->_('...')` / `self::_('...')` for plain strings | `clienttranslate('...')` | Not inside legacy `view.php`. Parameterised strings must go through notify or `UserException`; anything else moves to JS |
| `initStat` / `setStat` / `incStat` / `getStat` | `$this->tableStats`, `$this->playerStats` objects | See table-stats / player-stats docs |
| `$this-><action>Legacy(...)` + manual JSON decode | `$this->legacy-><action>(...)` | Getters return decoded values |
| Custom tables for misc values; numeric-only globals | `$this->bga->globals` (`set`, `get`, `delete`) | Any type |
| SQL updates of `player_score` / `player_score_aux` + score notifications | `$this->playerScore`, `$this->playerScoreAux` counters | Remove the manual panel-score notifications |
| Hand-rolled counters | `PlayerCounter` / `TableCounter` classes | |
| `mysql_fetch_assoc` | framework DB functions | Deprecated |
| `getGameName()` | delete | |
| `$g_user->get_id()` in action/view | `$this->getCurrentPlayerId()` | |
| Array state definitions in `states.inc.php` | State classes, or `GameStateBuilder` | |
| Zombie = pass (`zombiePass`) | Zombie plays randomly (recommended); set "Zombie Mode level" in metadata | |
| `setupPreferences()` reading `<select>` values (JS) | `onGameUserPreferenceChanged` | |
| `forceReload: true` on a preference only to apply `cssPref` | remove | `cssPref` applies instantly |

---

## 15. Migration guide: JS API old -> new

| Old | New | Notes |
|---|---|---|
| `this.ajaxcall(...)` + `this.checkAction(...)` | `this.bgaPerformAction(...)`, now `this.bga.actions.performAction(action, args, options)` | Mind the 3rd parameter when the old call had no `checkAction`. Rejection value is now `{ message, args }`, not a bare message |
| `this.checkAction(action, nomessage)` | `this.bga.actions.checkAction(action, nomessage)` | |
| `this.checkPossibleActions(action)` | `this.bga.actions.checkPossibleActions(action)` | |
| `this.isSpectator` | `this.bga.players.isCurrentPlayerSpectator()` | |
| `this.isCurrentPlayerActive()` | `this.bga.players.isCurrentPlayerActive()` | |
| `this.isPlayerActive(id)` | `this.bga.players.isPlayerActive(id)` | |
| `this.getActivePlayers()` | `this.bga.players.getActivePlayerIds()` | |
| `this.getActivePlayerId()` | `this.bga.players.getActivePlayerId()` | |
| `this.getFormattedPlayerName(...)` | `this.bga.players.getFormattedPlayerName(...)` | |
| `this.addAutomataPlayerPanel(...)` / hand-made bot panel | `this.bga.players.addAutomataPlayerPanel(...)` | |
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
| `this.scoreCtrl[id]` | `this.bga.playerPanels.getScoreCounter(id)` | |
| `this.getGameUserPreference(id)` | `this.bga.userPreferences.get(id)` | |
| `this.setGameUserPreference(id, value)` | `this.bga.userPreferences.set(id, value)` | |
| `dojo.subscribe(...)` per notification, `setSynchronous` durations | `this.bga.notifications.setupPromiseNotifications(...)` (was `this.bgaSetupPromiseNotifications`) | Handlers named `notif_*` are discovered automatically, should be `async`/return a Promise and wait as long as the old fixed duration did. A Promise-returning wait helper exists (fast-replay aware) |
| Dojo animations with callbacks | `await this.bgaPlayDojoAnimation(anim)`; better: BgaAnimations library | |
| `this.instantaneousMode` | `this.bga.gameui.bgaAnimationsActive()` | **Inverted** meaning |
| Overriding `format_string_recursive` | define `bgaFormatText(log, args)` | |
| `this.format_string_recursive` / `dojo.string.substitute` for translated templates | `this.bga.gameui.format_string` / `this.bga.gameui.format_string_recursive` | |
| Sounds declared in the template + global `playSound` | new load/play sound functions | See Game.js docs, "Sounds" |
| Hand-made stocks, animations, zoom | BGA JS libraries (BgaCards, BgaAnimations, ...) | |
| Game without dark-mode handling | theme data attribute on the page | See stylesheet docs, "Support of the Dark mode" |

---

## 16. Migration guide: dojo -> vanilla JS

| Dojo | Vanilla replacement | Notes |
|---|---|---|
| `dojo.byId("id")`, `$("id")` | `document.getElementById("id")` | |
| `dojo.query("sel")` | `document.querySelectorAll("sel")` / `document.querySelector("sel")` | |
| `dojo.connect(node, "onclick", fn)` | `node.addEventListener("click", fn)` | Event name loses the `on` prefix |
| `dojo.disconnect(handle)` | `handle.remove()` or `node.removeEventListener("click", fn)` | |
| `dojo.stopEvent(evt)` | `evt.preventDefault(); evt.stopPropagation();` | |
| `dojo.place(node, parent, "last")` | `parent.appendChild(node)`; for HTML strings `parent.insertAdjacentHTML('beforeend', html)` | |
| `dojo.create("tag", props, parent)` | `document.createElement("tag")`, set props, `parent.appendChild(el)` | |
| `dojo.style(node, "color", "red")` | `node.style.color = "red"` | |
| `dojo.style(node, "color")` | `getComputedStyle(node).color` | `dojo.style(node, "left"/"width"/...)` returned **numbers in px**, not CSS strings |
| `dojo.hasClass(node, c)` | `node.classList.contains(c)` | |
| `dojo.addClass(node, c)` | `node.classList.add(c)` | |
| `dojo.removeClass(node, c)` | `node.classList.remove(c)` | |
| `dojo.forEach(arr, fn)` | `arr.forEach(fn)` | |
| `dojo.map(arr, fn)` | `arr.map(fn)` | |
| `dojo.indexOf(arr, v)` | `arr.indexOf(v)` | |
| `dojo.fadeIn` / `dojo.fadeOut` etc. | BgaAnimations or CSS animations | |
| `dojo.hitch(this, "fn")` | `this.fn.bind(this)` or an arrow function | |
| `dojo.destroy(node)` | `node.remove()` | |
| `dojo.string.substitute(tpl, map)` | template literals | Not for translated strings containing variables; use the `format_string` helpers |
| `dojo.position(node)` | `node.getBoundingClientRect()` | `left, top, width, height` correspond to dojo's `x, y, w, h` |
| `dojo.clone(node)` | `node.cloneNode(true)` | Not in the wiki table; standard DOM |
| `this.inherited(arguments)` | `super.method(...)` | Not in the wiki table; consequence of ES6 classes |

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
| `declare(strict_types=1)` in new templates | TypeErrors where strings were passed as ints; can surface as HTTP 500 on load | Cast DB values (`(int)`), type parameters properly |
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

---

## 18. Unclear / verify

- **SFTP host and port.** Official page: `sftp.studio.boardgamearena.com`, port `22`. Wiki pages: `1.studio.boardgamearena.com`, port `2022` (stated emphatically). Use the official values first; if the connection fails, use whatever the welcome email states, then the wiki values.
- **Ignoring the helper files.** The official ignore list does not exclude `_ide_helper.php` / `bga-framework.d.ts`; the wiki's does. They are read-only on the server, so an upload attempt should be harmless or rejected - unverified. Adding them to `ignore` after the first download is the safe choice, but then "Download file" may need them temporarily removed from the list (the wiki hints at this for the first sync).
- **`watcher` and `remotefs.remote` keys** are documented for the Natizyskunk extension only.
- **"WireFerry"** is mentioned by name once in the wiki with no link or description.
- **PHP version typo.** The PHP 8 upgrade page says "upgrade to PHP 8.8 is complete ... can now use PHP 8.4-specific features"; every other page says 8.4. Treat as 8.4.
- **`gameinfos.inc.php` vs `gameinfos.jsonc`.** The migration guide says the `.inc.php` file "is still there"; the troubleshooting page already speaks of `gameinfos.jsonc`. Follow whatever the generated project contains; `exception_on_warning` is documented in PHP array syntax only.
- **`$this->tableOptions` / `$this->userPreferences` / `$this->playerScore` / `$this->legacy` / `$this->deckFactory` vs `$this->bga->...`.** The migration guide writes them directly on `$this`; the Cookbook uses `$this->bga->tableOptions`. Check `_ide_helper.php`.
- **`g_gamethemeurl` row** in section 15: the old global is common knowledge of legacy games, not named in the sources read; the new call `this.bga.images.getImgUrl` is documented.
- **Unit testing page (front-end)** and the exact content of the two official skills were not part of the sources for this file; only their existence and usage instructions are documented here.
- **Email in `ssh-keygen -C`** is just a label; the doc's sample address was obfuscated in the source copy.

---

## Sources

- https://doc.studio.boardgamearena.com/get-started/vscode-setup/
- https://doc.studio.boardgamearena.com/framework-documentation/ai-tooling/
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
