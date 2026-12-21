# 3. Studio workflow

Everything here was done on Studio in December 2026 unless marked otherwise.

## URLs

| Page | URL |
|---|---|
| Welcome / news | https://studio.boardgamearena.com/welcomestudio |
| Control panel (SSH key, account) | https://studio.boardgamearena.com/controlpanel |
| Manage games (your projects) | https://studio.boardgamearena.com/studio |
| Create a tutorial project | https://studio.boardgamearena.com/studio#new-tutorial |
| Create a real game project | https://studio.boardgamearena.com/studio#new-game |
| One project's page | `https://studio.boardgamearena.com/studiogame?game=<projectname>` |
| Lobby for one game | `https://studio.boardgamearena.com/lobby?game=<numeric id>` |
| A running table | `https://studio.boardgamearena.com/tableview?table=<table id>` |
| The same table as another test player | `...tableview?table=<table id>&as=<player id>` |
| Table results and statistics | `https://studio.boardgamearena.com/table?table=<table id>` |
| Available licences | https://studio.boardgamearena.com/licensing |
| All Studio projects | https://studio.boardgamearena.com/projects |

The numeric game id is in the "Play" link on the project page (here: `reversijeffmlakar` = 16991,
`heartsjeffmlakar` = 16992).

## Create a project

1. Manage games, then "Create a new project" (tutorial or game).
2. Choose the name. It becomes the folder name, the PHP namespace and the CSS file name, is lower
   case, and cannot be changed later. For a real game BGA wants the game's actual name.
3. Studio generates a working skeleton in `/<projectname>/` on the SFTP server.
4. Download it: `python tools/bga_sync.py pull <local folder named like the project>`.
5. Commit the untouched skeleton before changing anything, so later diffs show only your work.

What the skeleton contains:

```
<projectname>/
  gameinfos.jsonc  gameoptions.jsonc  gamepreferences.jsonc  stats.jsonc  dbmodel.sql
  <projectname>.css
  img/
  modules/php/Game.php
  modules/php/States/*.php        sample states
  modules/js/Game.js
  src-disabled/, tsconfig.json, rollup.config.mjs   optional TypeScript build (delete if unused)
  _ide_helper.php  bga-framework.d.ts               stubs, read-only
  misc/                                             never deployed; notes, source art
  LICENCE_BGA
```

The skeleton runs as generated: start a table to see it before editing.

## The edit-deploy-test loop

```
edit  ->  python tools/bga_sync.py push <project>  ->  reload the table page  ->  look
```

What must happen for a change to take effect:

| Changed | Then |
|---|---|
| PHP | Push. The next request uses it |
| `Game.js` | Push, reload the page |
| CSS | Push, click **CSS** in the debug toolbar (no reload needed) |
| Images | Push, hard reload (Ctrl+F5) if a stale copy shows |
| `gameinfos.jsonc` | Push, then project page: **Reload game informations** |
| `stats.jsonc` | Push, then **Reload statistics configuration** |
| `gameoptions.jsonc`, `gamepreferences.jsonc` | Push, then **Reload game options configuration** |
| `dbmodel.sql`, or anything `setupNewGame` creates | Push, then start a **new table**. Existing tables keep their old schema and data |

Forgetting a reload button is the usual reason a new option or statistic does not appear.

## Start a table

1. Open `https://studio.boardgamearena.com/lobby?game=<numeric id>` and click **Create**.
2. On the table page set the number of players with the - / + buttons and choose any game options.
3. Click **Express start**. Studio seats your test accounts and opens the game. No second browser
   or login is needed.

## Stop a table

In the game, open the menu at the top right (☰) and choose **Express STOP**. The same button
is on the table page (`/table?table=<table id>`), which then reads "Game has ended". Check there if
unsure: a stopped table shows "Game abandoned". Do this before starting
another table: an account can only sit at one real-time table at a time, and Studio redirects your
other tabs to the table in progress.

A table started before a breaking change (new DB columns, renamed states) usually cannot continue.
Stop it and create a new one.

## Things not to click

On the project page, the buttons that request alpha status or build a production version start
BGA's release process. They are not needed for development or testing. See
[the playbook](08-new-game-playbook.md) for when they become relevant.

## Sharing a project

The project page lets you add other developers (read-only or read-write). Studio test accounts
belong to you; another person needs their own developer account to play on Studio. Outside testers
only become possible at private alpha, on the production site.
