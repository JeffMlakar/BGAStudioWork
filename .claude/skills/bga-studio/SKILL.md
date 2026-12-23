---
name: bga-studio
description: Develop, deploy and test a Board Game Arena (BGA) game on BGA Studio. Use when writing or changing BGA game code (Game.php, state classes, Game.js, gameinfos/gameoptions/stats jsonc, dbmodel.sql), deploying a project to Studio over SFTP, starting or playing Studio test tables as several players, preparing BGA game art, or planning a new BGA game from its rules.
---

# BGA Studio development

The knowledge base for this skill is the BGAStudioWork repository: `C:\GitHubPersonal\BGAStudioWork`
(https://github.com/JeffMlakar/BGAStudioWork). Paths below are relative to that repository's
root, called `KB`. If you are working in another repository, read from `KB` but do not edit it
unless asked.

## Read first

| When | Read |
|---|---|
| Always, once per session | `KB/docs/01-overview.md`, `KB/docs/05-architecture-quickstart.md` |
| Before deploying or opening Studio | `KB/docs/03-studio-workflow.md` |
| Before testing | `KB/docs/04-testing.md` |
| Starting a new game | `KB/docs/08-new-game-playbook.md` |
| Making or changing images | `KB/docs/07-art-pipeline.md` |
| Any API question | `KB/docs/reference/api-signatures.md`, then the topic file listed in `KB/docs/README.md` |

Working examples of every pattern: `KB/tutorials/reversijeffmlakar` (board game) and
`KB/tutorials/heartsjeffmlakar` (card game, hidden information, simultaneous play).

## Ground rules

1. **Signatures come from the project's `_ide_helper.php` and `bga-framework.d.ts`**, not from memory
   and not from older BGA games. The framework changed in 2025-2026; `states.inc.php`, `.tpl`
   files, `dojo`, `Deck` and `self::` calls are legacy. Refresh the stubs with `bga_sync.py helpers`.
2. **The server is the authority.** Each `act*` method validates from freshly computed data,
   mutates, notifies, and returns the next state. The client only displays and asks.
3. **Hidden information goes only to its owner**: `_private` in `getArgs` and notifications,
   a `getAllDatas` filtered on the injected viewer. Check a spectator's data after every change
   that touches visibility.
4. **Reload equals live.** After any move, a page reload must show the same position that
   notifications produced.
5. **Every player state has a working `zombie`** that calls the real action with a legal choice.
6. **Never guess a rule.** Record the question in the game's `RULES-ANALYSIS.md` and ask.
7. **One step at a time**: implement one state or workflow, deploy, play it on Studio, commit.

## Deploy

```
python KB/tools/bga_sync.py push <project_dir>            # upload changes
python KB/tools/bga_sync.py push <project_dir> --dry-run
python KB/tools/bga_sync.py helpers <project_dir>         # refresh stubs
```

Authentication is an SSH key through the `bgastudio` host alias in `~/.ssh/config`
(`KB/docs/02-setup.md`). Never read, type or store the SFTP, database or website passwords. If the
key does not work, stop and tell the user.

Before a push, run `php -l` on every changed PHP file, and the project's unit tests if it has any
(`php vendor/bin/phpunit`, `npm run test:frontend`).

After a push:

| Changed | Also needed |
|---|---|
| PHP, JS | reload the table page |
| CSS | **CSS** button in the debug toolbar |
| `gameinfos.jsonc` / `stats.jsonc` / `gameoptions.jsonc`, `gamepreferences.jsonc` | the matching **Reload ...** button on `https://studio.boardgamearena.com/studiogame?game=<project>` |
| `dbmodel.sql`, setup code, state ids | a **new table** |

## Test on Studio through the browser

Requires browser automation (Claude in Chrome) with the user logged in to Studio.

1. `https://studio.boardgamearena.com/lobby?game=<numeric id>` → **Create** → set player count and
   options → **Express start**.
2. The table is `https://studio.boardgamearena.com/tableview?table=<id>`. Open any seat with
   `&as=<player id>`; a test account that is not seated gives a spectator view.
3. The game is inside an iframe. Script it with:
   ```js
   const w = document.querySelector('iframe').contentWindow, g = w.gameui;
   g.gamedatas.gamestate.name; g.gamedatas.gamestate.args; g.gamedatas;
   await g.bgaPerformAction('actName', {...});                                   // normal
   await g.bgaPerformAction('actName', {...}, {checkAction:false, checkPossibleActions:false}); // forged
   ```
   `gameui` is undefined on the top page; a script that uses it there tests nothing.
4. Debug toolbar (bottom): ▶ plays N zombie moves, Save/Load 1-3, →State jumps to a state id, the bug
   icon runs `debug_*` functions, Input/Output and the log buttons show traffic and PHP errors.
5. Run the checklist in `KB/docs/04-testing.md`: full game by zombies, forged illegal and
   out-of-turn actions rejected, each viewer's data free of others' secrets, reload matches live.
6. Also in `KB/docs/04-testing.md`: dummy translations, phone width by narrowing the iframe,
   replays, and local front-end unit tests (`npm run test:frontend`).
7. When finished: ☰ menu (top right) → **Express STOP**, or the same button on `/table?table=<id>`.

Report what was actually played and observed separately from what was only read or linted.

## Boundaries

- Allowed without asking: pushing to Studio, creating, playing and stopping Studio test tables,
  using the debug toolbar.
- Ask first: anything on the project page that requests alpha status or builds a production
  version, anything on boardgamearena.com (the production site), uploading or removing SSH keys,
  deleting a Studio project.
- Never commit credentials, the BGA welcome email, private keys, or art that is not cleared for
  publication. Keep such material in a git-ignored folder.

## New game: order of work

`KB/docs/08-new-game-playbook.md` in full. In short: licensing question → repository and skeleton
→ `RULES.md` and `RULES-ANALYSIS.md` → state graph as stubs, walked end to end → data model →
setup and `getAllDatas` → actions one state at a time (helper, args, action, zombie, client,
notification, debug function) → automatic states, scoring, end, progression, statistics → layout
and art → full test checklist.

BGA also publishes an official agent skill, `create-bga-game-project`, with detailed per-workflow
instructions (install notes in `KB/docs/reference/tooling-and-migration.md` section 11). Use it
for what to build in each workflow, and this skill for deploying, playing and verifying.
