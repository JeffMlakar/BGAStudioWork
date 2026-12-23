# BGA Studio development docs

Written December 2026 from the official documentation, the legacy wiki, the framework's own type
stubs, and two tutorial games built and played on Studio from this repo. Where something was only
read and not tried, the guide says so.

## Guides (read in order the first time)

| # | Guide | What it answers |
|---|---|---|
| 1 | [Overview](01-overview.md) | What BGA Studio is, how a game is put together, which docs to trust |
| 2 | [Setup](02-setup.md) | Accounts, SSH key, the sync tool, editor helpers, a new machine |
| 3 | [Studio workflow](03-studio-workflow.md) | Creating a project, deploying, starting and stopping tables, every URL |
| 4 | [Testing](04-testing.md) | Playing as several players, the debug toolbar, scripted checks, the test checklist |
| 5 | [Architecture quick start](05-architecture-quickstart.md) | The minimum code for a working game, server and client |
| 6 | [Tutorial notes](06-tutorial-notes.md) | What the Reversi and Hearts tutorials teach, and where they are wrong |
| 7 | [Art pipeline](07-art-pipeline.md) | Image rules, tools, sprite sheets, placeholders |
| 8 | [New game playbook](08-new-game-playbook.md) | Step-by-step plan for building an original game, including licensing and release |
| 9 | [Field notes: Tanimos](09-field-notes-tanimos.md) | What building a free-form SVG game taught: framework surprises, browser-driven testing tricks, simulation |

## Reference (look things up)

| File | Covers |
|---|---|
| [api-signatures.md](reference/api-signatures.md) | Every PHP and JS signature, taken from `_ide_helper.php` and `bga-framework.d.ts`. The tie-breaker when prose disagrees |
| [backend-game-logic.md](reference/backend-game-logic.md) | `Game.php`: setup, `getAllDatas`, players, actions, notifications, DB, globals, scores, undo, exceptions |
| [backend-state-machine.md](reference/backend-state-machine.md) | State classes, args, transitions, zombie, multi-active and private states, two worked examples |
| [backend-config.md](reference/backend-config.md) | `gameinfos.jsonc`, `stats.jsonc`, `gameoptions.jsonc`, `gamepreferences.jsonc`, `dbmodel.sql`, zombie mode |
| [backend-libs.md](reference/backend-libs.md) | ItemManager, PlayerCounter, TableCounter, deprecated Deck, PHP unit tests |
| [frontend-game-interface.md](reference/frontend-game-interface.md) | `Game.js`: `bga.*` services, states, status bar, actions, notifications, panels, dialogs |
| [frontend-libs.md](reference/frontend-libs.md) | Which client library to use and how to load it |
| [frontend-libs-api.md](reference/frontend-libs-api.md) | Full API of bga-animations, bga-cards, bga-dice, bga-zoom, bga-autofit, bga-score-sheet, bga-jump-to |
| [frontend-art-css-mobile.md](reference/frontend-art-css-mobile.md) | Art rules, CSS, sprites, dark mode, mobile, optional TypeScript/SCSS build |
| [guidelines.md](reference/guidelines.md) | BGA's UX and code rules, and the pre-release checklist |
| [translations-and-replay.md](reference/translations-and-replay.md) | `clienttranslate`, `_()`, what breaks translation, what breaks replays |
| [cookbook.md](reference/cookbook.md) | Recipes: logs, tooltips, client states, undo, out-of-turn actions, deploy safety |
| [debugging-and-troubleshooting.md](reference/debugging-and-troubleshooting.md) | Logs, debug functions, symptom tables |
| [tooling-and-migration.md](reference/tooling-and-migration.md) | Editors, sync options, AI skills, legacy-to-modern migration |
| [lifecycle-licensing-release.md](reference/lifecycle-licensing-release.md) | Licences, statuses, alpha/beta/release, duties after release |

Each reference file ends with a "still open" list of points the sources left unclear.

## Working code

- [`tutorials/reversijeffmlakar`](../tutorials/reversijeffmlakar): a board game with one action, a custom DB-backed board, flip animation.
- [`tutorials/heartsjeffmlakar`](../tutorials/heartsjeffmlakar): a card game with hidden hands, simultaneous passing, rounds, a table option, statistics, debug functions.
- [`tools/bga_sync.py`](../tools/bga_sync.py): deploy to Studio. [`tools/make_sprite.py`](../tools/make_sprite.py): build image assets.
