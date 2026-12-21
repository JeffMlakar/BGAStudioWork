# 1. Overview

## What BGA Studio is

Board Game Arena (BGA) runs board games in the browser. BGA Studio is its development site: a
separate copy of BGA at `studio.boardgamearena.com` where you write a game, run it, and play it
with test accounts. Nothing on Studio is visible to ordinary BGA players.

There is no local runtime. Your code runs on BGA's Studio server. You edit files locally, upload
them over SFTP, and reload the game page.

```
local project folder  --SFTP-->  Studio server (/<projectname>/)  -->  https://studio.boardgamearena.com
```

## How a game is put together

| Part | File(s) | Language | Role |
|---|---|---|---|
| Rules engine | `modules/php/Game.php` | PHP 8.4 | Setup, what each viewer may see, scores, progression |
| States | `modules/php/States/*.php` | PHP | One class per game state: who acts, legal moves, the actions, the next state |
| Storage | `dbmodel.sql`, ItemManager classes | MySQL | Every table (game instance) gets its own database |
| Interface | `modules/js/Game.js` | ES modules | Draws the table, sends actions, plays notifications |
| Style and art | `<projectname>.css`, `img/` | CSS, WebP | Layout and sprites |
| Configuration | `gameinfos.jsonc`, `gameoptions.jsonc`, `gamepreferences.jsonc`, `stats.jsonc` | JSON with comments | Player counts, variants, preferences, statistics |

The loop for every move:

1. The server enters a state and computes its arguments (`getArgs`), such as the legal moves.
2. The client shows the state's prompt and controls to the active player.
3. The player acts; the client calls `performAction('actSomething', {...})`.
4. The server validates, changes the database, sends notifications, and returns the next state.
5. Every client plays the notifications (animations, log lines) and the cycle repeats.

Three rules follow from this and explain most bugs:

- **The server is the only authority.** The client never decides legality or outcomes. Anything a
  browser sends can be forged, so every action re-validates.
- **A page reload must rebuild the same picture.** `getAllDatas` plus the current state's args must
  reproduce what notifications built up incrementally.
- **Hidden information never leaves the server for the wrong viewer.** Not in `getAllDatas`, not in
  public state args, not in notification payloads, not in DOM attributes.

## Which documentation to trust

| Source | URL | Status |
|---|---|---|
| Official docs | https://doc.studio.boardgamearena.com/ | Current. 86 pages: Get Started, two tutorials, framework reference, guidelines, AI tooling |
| Framework stubs | `_ide_helper.php`, `bga-framework.d.ts` in every project | Ground truth for signatures. Refresh with `bga_sync.py helpers` |
| Legacy wiki | https://en.doc.boardgamearena.com/Studio | Community-maintained, partly outdated. Still the best source on licensing and release steps |
| `references/` in this repo | local only, git-ignored | The welcome email and personal notes. Contains credentials; partly outdated (it predates the SSH-key setup) |

The framework changed a lot in 2025-2026. Older material (and most open-source BGA games) uses
`states.inc.php`, `.tpl` templates, `dojo`, `Deck`, `self::` calls and `X.game.php`. All of that
still runs but is deprecated. New code uses state classes, `$this->bga->...` services, ItemManager
and a plain ES-module `Game.js`. When two sources disagree, prefer the stubs, then the official
docs, then the wiki.

## Platform facts

- PHP 8.4. MySQL 8.0 on Studio, 5.7 on production, so avoid MySQL-8-only SQL.
- No Composer packages, no npm packages at runtime. Client libraries come from BGA
  (`bga-animations`, `bga-cards`, `bga-dice` and others) and are loaded with `importEsmLib`.
- A build step is optional. Both tutorials here are plain JavaScript and CSS with none.
- 2 to N players per table, real-time or turn-based, with spectators, replays and translation
  provided by the framework.
