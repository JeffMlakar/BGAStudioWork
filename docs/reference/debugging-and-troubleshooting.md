# Debugging and troubleshooting on BGA Studio

How to see what your game is doing on Studio, how to reproduce situations quickly, and a
symptom -> cause -> fix catalogue. Official docs (doc.studio.boardgamearena.com) win over the older
wiki; wiki-only material is marked *(wiki)* and legacy mechanisms are marked **legacy**.

## Table of contents

1. [Fast orientation](#1-fast-orientation)
2. [The Studio debug toolbar](#2-the-studio-debug-toolbar)
3. [Where each log is](#3-where-each-log-is)
4. [PHP tracing and dump functions](#4-php-tracing-and-dump-functions)
5. [Custom `debug_` functions](#5-custom-debug_-functions)
6. [Auto-play with zombie logic: `$this->bga->debug->playUntil`](#6-auto-play-with-zombie-logic)
7. [Save / load game states](#7-save--load-game-states)
8. [Loading a production bug report](#8-loading-a-production-bug-report)
9. [Environment check: Studio vs production](#9-environment-check-studio-vs-production)
10. [Debugging `setupNewGame`, first states and end of game](#10-debugging-setupnewgame-first-states-and-end-of-game)
11. [Browser-side debugging](#11-browser-side-debugging)
12. [Database inspection (phpMyAdmin)](#12-database-inspection-phpmyadmin)
13. [Table handling tips (start, stop, switch player, zombie, hung table)](#13-table-handling-tips)
14. [What to reload after changing which file](#14-what-to-reload-after-changing-which-file)
15. [Production error reporting (Sentry viewer)](#15-production-error-reporting-sentry-viewer)
16. [Symptom -> cause -> fix tables](#16-symptom---cause---fix-tables)
17. [FAQ items](#17-faq-items)
18. [Unclear / verify](#18-unclear--verify)
19. [Sources](#sources)

---

## 1. Fast orientation

| I want to... | Use |
|---|---|
| See my PHP traces and every SQL statement | Toolbar > Logs > **Request & SQL** |
| See PHP exceptions with stack trace | Toolbar > Logs > **Unexpected exceptions** |
| See which actions were sent and which notifications arrived | Toolbar > **Input / Output** |
| Look at / edit the table's DB | Toolbar > database icon (phpMyAdmin) |
| Set up a situation instantly | a `debug_` function in `Game.php`, run from the bug icon |
| Retry the same situation repeatedly | Save 1/2/3 then Load, or "Load previous state" |
| Skip ahead in a game | Play-move buttons (zombie logic) or Jump to state |
| Act as another player | click the player name in the toolbar / arrow in the player panel |
| Poke the client from the console | `gameui.GameModule.<member>` (older games: `gameui.<member>`) |
| Read JS errors | Browser DevTools console (F12) |
| See production errors | game page on Studio > "Errors in production" block |

Mental model to keep: an action request returns no data. All results reach clients through
notifications, and the page after F5 is rebuilt only from `getAllDatas`. Nothing in PHP memory
survives between requests.

---

## 2. The Studio debug toolbar

Shown on every Studio table. The first row is links (no effect on game state); the second row
navigates/changes game state. Some controls are hidden by default: open the Settings menu (the
`...` at the right end of the toolbar) to show them.

| Control | What it does |
|---|---|
| **DB** (database icon) | Opens the current table's database in a new tab. If you edit values often, write a `debug_` function instead. |
| **Input / Output** | Lists game actions sent and notifications received, with parameters. |
| **Logs > Request & SQL** | The table's request and SQL log (also where `trace`/`debug`/`dump` output goes). |
| **Logs > Unexpected exceptions** | Same log filtered to unexpected exceptions. |
| **Preloaded assets** | Images, sounds and fonts preloaded at setup, with load status and preview. |
| **Reload page** (reload icon) | Reloads the game view. |
| **CSS** | Reloads only the game stylesheet, no page reload (fast for layout work). |
| **Dummy translations** | Reloads and wraps every translated string in guillemets. Any visible text without them is missing a translation call. |
| **Open as player** (player names, **Spectator**) | Opens the table from that player's (or a spectator's) perspective in a new tab. |
| **Save 1 / Save 2 / Save 3**, matching **Load** | Save / restore full table state in three slots. |
| **Load previous state** | Restore the state saved automatically before the last game action. |
| **Load bug report** | Enter a bug report id, click Load: restores that report's saved state into this table and also stores it in slot 1. |
| **Play one move** (play icon) | Runs one iteration of zombie logic. |
| **Play moves** (number with - / +, play icon) | Runs that many iterations; each iteration runs zombie logic for all active players. |
| **Play until current player is active** (play + player icon) | Zombie moves until the viewed player is active (no-op if already active). |
| **Play until end of game** (skip icon) | Zombie moves to the end; your zombie logic must be able to finish a game. |
| **Jump to state** (State > select > Apply) | Jump straight to a state, e.g. `EndScore` to test final scoring. |
| **Globals** | View / add / edit / delete game globals. |
| **Counters** | View / edit registered table and player counters. |
| **State actions** | Lists actions available in the current state; submit one with parameters. |
| **Debug functions** (bug icon) | Runs a `debug_` function; ones with parameters open a dialog. |

The play buttons require the zombie methods of your states to be implemented.

*(wiki, older UI)* The same things used to be reached through three links at the bottom of the
game area - "Go to game database", "BGA request&SQL logs", "BGA unexpected exceptions logs" - plus
separate Save & restore and Input/Output sections under the board. If you see that layout, it is
the same functionality.

---

## 3. Where each log is

### 3.1 Request & SQL log (Studio)

- **Open:** toolbar > Logs > Request & SQL (legacy link text "BGA request&SQL logs").
- **Contains:** all tables, all severities - every request, its response line, every SQL statement with duration, and your own `trace`/`debug`/`dump` output.
- **Use it for:** checking the SQL you built, following PHP traces, finding slow requests.

Line formats *(wiki)*:

```
<date> [info]   [T<table>] [<userId>/<userName>] /<game>/<game>/<action>.html?...        request
<date> [notice] [T<table>] [<userId>/<userName>] OK-0 169 d141 ... /<game>/<game>/...    response
<date> [info]   [T<table>] [<userId>/<userName>] 0.26 SELECT ...                          SQL (ms)
```

In a response line (`[notice]`, normally one per request): `OK-0` = finished with no exception
(expected or not); the next number = total processing time in ms; `d<number>` = total DB time in ms.

### 3.2 Unexpected exceptions log (Studio)

- **Open:** toolbar > Logs > Unexpected exceptions (legacy "BGA unexpected exceptions logs").
- **Contains:** the same log restricted to severity warning and above: full stack traces of unexpected exceptions, plus anything you write with `warn()` / `error()`.
- **Tip:** the SQL log is very noisy; temporarily using `$this->warn(...)` puts your traces in this short log. Remove them afterwards.

### 3.3 Game-server error log for a game that will not start

When "Express start" fails without an explicit message, check the logs above (the wiki calls it
the "Gameserver error log"). Errors raised inside `setupNewGame` are almost never logged - see
section 10.

### 3.4 Production logs

- Game page on Studio: `https://studio.boardgamearena.com/studiogame?game=<gamename>`, scroll to the **"Errors in production"** block at the bottom.
- Button **"Display recent errors from production"** (the Practical debugging page words it "Display recent errors from production (unexpected errors)" and places it on the game's control panel).
- Button for **backend & frontend issues reporting** opens the Sentry-based viewer (section 15).
- The block also covers syntax-error reporting.
- Only `error`-level traces are recorded in production.

### 3.5 Input/Output panel

AJAX calls (outputs) are prefixed `>`; notifications (inputs) are prefixed `<`. *(wiki)* Clicking a
notification title re-sends that notification to the interface immediately - handy for iterating
on a notification handler/animation. Loading this panel can dominate page reload time (see 11.6).

### 3.6 Browser console

JS errors, your `console.log` output, and extra hints for generic red-banner errors (e.g. "Move not
authorized now: X"). PHP warnings can also surface in the game's replay log on the right of the
table.

---

## 4. PHP tracing and dump functions

Called on the game object (`$this->...` in `Game.php`).

| Call | Level | Lands in | Production |
|---|---|---|---|
| `$this->dump('label', $variable)` | debug | Request & SQL log | no |
| `$this->debug($message)` | debug | Request & SQL log | no |
| `$this->trace($message)` | info | Request & SQL log | no |
| `$this->warn($message)` | warning | Unexpected exceptions log | no |
| `$this->error($message)` | error | Unexpected exceptions log | **yes** - critical problems only |

```php
$this->trace("resolveEffect start, effect=$effectId");
$this->dump('legalMoves', $moves);
```

**Tracing does not work** in the constructor, in `setupNewGame`, or in game states that run
immediately after the starting state. Use section 10 instead.

### Dump-and-stop techniques

Prepare the situation with a save slot first so one click reproduces it.

```php
// 1. Throw the value at yourself (rolls back the action)
$text = json_encode($myVar, JSON_PRETTY_PRINT);          // or var_export($myVar, true)
throw new \Bga\GameFramework\UserException('at checkpoint A: ${value}', args: ['value' => $text]);

// 2. Raw output + die (client will fail to parse the answer; wrap in <pre> to read it)
echo '<pre>'; var_dump($myVar); echo '</pre>'; die('ok');
```

### Debugging offline

For intricate pure logic, stub the framework and run it under a local PHP CLI/IDE debugger. Stubs:
<https://github.com/elaskavaia/bga-sharedcode/raw/master/misc/module/table/table.game.php>; test
harness described on the wiki page "Testing by developer".

---

## 5. Custom `debug_` functions

- Define methods in `modules/php/Game.php` whose names start with `debug_`. Studio detects them and their parameters automatically.
- Run them from the toolbar's bug icon. No parameters: runs immediately. With parameters: listed with `...` and a dialog asks for values. (Running them by typing in the table chat is not documented in the sources used here - see section 18.)
- Add `#[Debug(reload: true)]` (import `Bga\GameFramework\Actions\Debug`) to reload the interface afterwards so it shows the changed data.
- Traces **do** work inside them, which makes them the way to debug setup code.

```php
use Bga\GameFramework\Actions\Debug;

#[Debug(reload: true)]
function debug_setCardType(int $id, int $type, int $typeArg = 0): void
{
    // column names are those of the standard Deck table; adapt to your schema
    $this->bga->db->execute(
        'UPDATE card SET card_type = ?, card_type_arg = ? WHERE card_id = ?',
        [$type, $typeArg, $id],
    );
}

function debug_testUpgradeTableDb(int $version = 0): void
{
    $this->upgradeTableDb($version);          // exercise a DB migration
}
```

Typical uses: give a player a specific card, set resources, jump scores, re-run setup, test
`upgradeTableDb`, auto-play to a point (next section).

---

## 6. Auto-play with zombie logic

`$this->bga->debug->playUntil(callable $fn)`

- The callback receives an iteration counter starting at 0 and is checked **before** each iteration. While it returns `false`, the counter is incremented and the zombie method is run for each active player. Stops when it returns `true`.
- One iteration can advance several players; it is not "one turn".
- Always include a bound that becomes true even if the game stops advancing (iteration cap, game end).
- Prerequisite: zombie methods implemented for your states.

```php
function debug_playTenIterations(): void
{
    $this->bga->debug->playUntil(fn (int $count): bool => $count >= 10);
}

function debug_playToHalf(): void              // e.g. to test conceding at 50 %
{
    $this->bga->debug->playUntil(fn (int $count): bool =>
        $this->gamestate->getCurrentMainStateId() >= ST_END_GAME
        || $this->getGameProgression() >= 50
        || $count >= 100);
}

function debug_playToNextRound(): void
{
    $round = $this->getCurrentRound();          // your own helper
    $this->bga->debug->playUntil(fn (int $count): bool => $this->getCurrentRound() > $round || $count >= 200);
}

function debug_playUntilTurnOf(int $playerId): void
{
    $this->bga->debug->playUntil(fn (int $count): bool =>
        (int) $this->getActivePlayerId() === $playerId || $count >= 200);
}
```

(`ST_END_GAME` is a constant the official example assumes you define for the end state id.)

---

## 7. Save / load game states

- Toolbar: **Save 1/2/3** stores the complete DB state of the table; the matching **Load** restores it. **Load previous state** restores the automatic snapshot taken before the last action.
- Workflow: save just before the buggy step, then load / fix / retry as often as needed.
- Limits *(wiki)*:
  - Restore no longer works once the game is over (so keep the game from ending while debugging the end - section 10.3).
  - A save from one table cannot be loaded into another table.
  - Only the tab where you clicked is refreshed; refresh other player tabs manually.
- Loading a bug report overwrites slot 1.

---

## 8. Loading a production bug report

When a player files a bug report in production, a snapshot of the table DB is stored.

1. On Studio, create a table of the same game with the **same number of players** as the reported table, and start it.
2. In the toolbar's "Load bug report" section enter the bug report id and click **Load**. (Official docs: you can also load directly from the bug report page.)
3. The state is restored into the current table and also saved in slot 1, so "Load 1" returns to it.

---

## 9. Environment check: Studio vs production

`Bga\GameFramework\Table::getBgaEnvironment()` returns `'studio'` or `'prod'`.

```php
if ($this->getBgaEnvironment() === 'studio') {
    // testing-only hook, e.g. enable an unfinished expansion
}
```

**Legacy:** from a `<gamename>.view.php` file use `$this->game->getBgaEnvironment()`.
Keep such branches minimal: code should otherwise be identical in both environments so that
validation on Studio is meaningful.

---

## 10. Debugging `setupNewGame`, first states and end of game

### 10.1 `setupNewGame`

Typical reasons a game will not start:

- SQL error in `dbmodel.sql`.
- PHP syntax error.
- Exception in `setupNewGame`.
- Exception or misconfiguration in the first game state reached from the initial state.
- Exception in the args or action method of the first player state.

A mistake inside `setupNewGame` (even one bad SQL string) usually surfaces only as a generic "BGA
service error", and traces are not recorded there. Recommended structure:

```php
protected function setupNewGame($players, $options = []): void
{
    // ... template code untouched: player rows, colours, first active player ...
    $this->initTables();                    // the only line you add
}

function initTables(): void
{
    try {
        $players = $this->loadPlayersBasicInfos();
        // create cards/tokens ...
    } catch (\Exception $e) {
        $this->error('Fatal error while creating game');   // not reliably logged during real setup
        $this->dump('err', $e);
    }
}

function debug_initTables(): void           // re-run setup with working logs and a UI refresh
{
    $this->deleteAllTables();               // your helper: empty your own tables first
    $this->initTables();
    $this->bga->notify->player($this->getActivePlayerId(), 'resetInterfaceWithAllDatas', '', $this->getAllTableDatas());
    $this->bga->notify->all('message', 'setup re-run', []);
}
```

Rules inside setup code: no notifications, no "current player", no `getActivePlayerName()`; get
players via `$this->loadPlayersBasicInfos()`. If the game cannot start at all, comment out the
`initTables()` call, start the table, and run only `debug_initTables` until it works.

### 10.2 A game state right after the start state

Same blind spot. Insert a temporary player state where the player just presses OK before
transitioning to the state under test; remove it when done.

### 10.3 End of game

Once the game has ended, saved states cannot be restored. In Studio, route to a parking player
state instead of the real end:

```php
$this->computeFinalScores();
if ($this->getBgaEnvironment() === 'studio') {
    $this->gamestate->nextState('debugEnd');     // player state "Game Over" whose only action leads to the end state
} else {
    $this->gamestate->nextState('end');
}
```

Add the extra transition and the parking state to your state machine (the wiki shows it in legacy
`states.inc.php` array form with a player state `playerGameEnd` having transitions to the end
state and to itself). The modern toolbar's **Jump to state** (e.g. to `EndScore`) is an
alternative way to test final scoring repeatedly.

### 10.4 Premium waiting screen

Free players sometimes get a waiting screen before a game. To simulate it on Studio open
`https://studio.boardgamearena.com?studioLockingDuration=10` (seconds); reset with
`?studioLockingDuration=0` or by restarting the browser (session value).

---

## 11. Browser-side debugging

### 11.1 Tools

Chrome is recommended (DevTools via F12); test in a second browser as well. Hard-reload with
Ctrl+F5 / Ctrl+Shift+R; if images still look stale, DevTools > Network > tick "Disable cache".

### 11.2 Console access to the game object

- `gameui.GameModule.<methodOrProperty>` for games using `modules/js/Game.js`.
- `gameui.<methodOrProperty>` for older games.

```js
gameui.GameModule.gamedatas            // inspect current data
gameui.GameModule.placeToken({ key: 'meeple_ff0000_1', location: 'actionspot_2', state: 0 });
```

### 11.3 Breakpoints

- Put `debugger;` in your JS, upload, reload with DevTools open.
- Or set breakpoints in the Sources tab. Cache-busting URL parameters make breakpoints vanish on F5; adding a final line `//# sourceURL=<yourfile>.js` to the file keeps the mapping stable.
- `console.log(obj)` for structures; precede with a marker line to find it. `alert()` only for simple values/flow checks.

### 11.4 HTML/CSS

- Use the Elements tab (not "view source": the DOM is built by JS). The element picker shows applied rules; edits are live, copy them back to your files afterwards.
- Element invisible? Give it `background-color: red` to tell "not there" from "hidden by CSS".
- CSS change has no effect? Add `display: none` to the same rule: if the element stays, the selector is wrong, not the property.
- After CSS edits use the toolbar **CSS** button instead of a full reload.
- Style by state with the `gamestate_<stateName>` class on `#overall-content`.

### 11.5 Inspecting a tooltip

- DevTools open on Sources, hover until the tooltip shows, press **F8** to pause script execution; then find the tooltip at the bottom of the DOM (a `dijitTooltip` element) in Elements. Resume with F8.
- Or: with a large DevTools window, hover, then Alt+Tab to DevTools so mouse-out never fires.

### 11.6 Speeding up reloads *(wiki)*

- The Input/Output debug section can take most of the reload time. Legacy trick: remove it at the top of `setup` with `dojo.destroy('debug_output')` (side effects unexplored; with the modern toolbar the panel is opened on demand).
- For pure layout work, save the rendered page as `misc/test.html` in your project and point its stylesheet link at `../<gamename>.css` so CSS and images load from disk (keep `misc/` out of uploads).

### 11.7 Online syntax checkers

PHP <https://phpcodechecker.com/> - JS <http://esprima.org/demo/validate.html> - CSS
<http://jigsaw.w3.org/css-validator/> - feature support <https://caniuse.com/>. Control Panel >
Manage Games > your project > **Check project** runs static analysis for common and translation
problems. A **dry-run build** from the control panel lists all translatable strings (useful for
spell-checking).

---

## 12. Database inspection (phpMyAdmin)

- Toolbar database icon (legacy link: "Go to game database" under the game area) opens phpMyAdmin on the current table's database, named `ebd_<gamename>_<tableid>`.
- You may view and edit rows. Reload the game page afterwards (or write the change as a `debug_` function with `#[Debug(reload: true)]`).
- Framework tables you will meet: `player`, `global` (state machine values and legacy numeric globals), `stats`, `playermultiactive` (only when `$this->bIndependantMultiactiveTable = true`), plus the any-type globals table (`bga_globals`) and your own.
- Rescue for "interface loops with `Cannot read property 'is_ai' of undefined`": the active player id became 0. In table `global`, set the row with `global_id = 2` (active player) to a valid player id (the wiki suggests copying one from row 5).
- All values read back in PHP are strings; cast.

---

## 13. Table handling tips

- **Start in one click:** Play now > set type Simple game / Turn-based / Manual > choose your game > Create > set max players if you want e.g. exactly 3 > **Express Start**.
- **Stop in one click:** menu icon (top right) > **Express Stop** ("Quit this game" in a solo game).
- **Switch player:** toolbar player names / the small coloured arrow beside each name in the player panel opens that player's view in a new tab. No second login needed. The URL parameter `&testuser=<playerId>` selects the viewer; a non-player id gives a spectator view.
- **"This is not your turn" while testing:** you are acting from the wrong player's tab; switch with the arrow.
- **Zombify a player:** open that player's view and choose Quit game. Use friendly mode so test accounts do not lose karma.
- **Hung table you cannot enter:** open `https://studio.boardgamearena.com/#!table?table=<tableId>` and stop it from there.
- **Reset a project to the template:** game page in the control panel > "Source code version control" > "Copy code from another project onto current project" with source `emptygame` (do not delete/recreate the project).

---

## 14. What to reload after changing which file

| Changed | Needed before it takes effect |
|---|---|
| PHP game logic | upload; next request uses it (existing tables keep their DB) |
| `dbmodel.sql` | upload; applies to **new** tables only |
| JS | upload; reload the page (F5) |
| CSS | upload; toolbar **CSS** button or hard reload |
| Images used in game | upload; available immediately; clear browser cache / Ctrl+F5 if stale |
| `game_box.png`, `game_icon.png`, `publisher.png` (**legacy** names from the FAQ) | Control Panel > Manage Games > your game > "Reload game box image"; after alpha release use the metadata manager |
| Game options / preferences (`gameoptions.json`, `gamepreferences.json`) | "Reload game options configuration" |
| Statistics (`stats.json`) | "Reload statistics configuration" |
| Game infos (`gameinfos.jsonc`) | "Reload game information" |

The reload buttons are on Control Panel > Manage Games > your game. Forgetting them is the usual
reason "my new option/stat does not show". The wiki page "Studio file reference" has the per-file
detail.

After a **production** deploy, PHP switches immediately but open clients keep old JS until they
refresh - see the force-reload recipe in `cookbook.md` (15.2).

---

## 15. Production error reporting (Sentry viewer)

Opened from the "Errors in production" block (backend & frontend issues reporting).

- **Event** = one error/warning occurrence (browser or server). **Issue** = events grouped by code location (grouping can be wrong). **Issue ID** is prefixed by project: `GAMESERVER-JS-...` = frontend. **Projects** exposed: `gameserver-js` (frontend) and `gameserver` (backend). **Tags** = metadata (browser, user id, ...). **Release** = package + version; two exist: the BGA main site release and your game release.
- **Issue list:** filter by project; 25 per page; sort by number of events, last seen, first seen (compare with your deploy dates), or trend. Columns: ID, type, description, first/last seen, event count and user count. Some frontend entries are BGA's own errors - an empty stack trace on the detail page is the hint.
- **Issue detail** (defaults to the latest event): main info (type, description, id, priority, counts, first/last seen), culprit (file position + release), stack trace (only your game's frames by default; frontend can toggle BGA frames; code may be minified), request (URL without query, method, query params), tags, statistics (histogram for last day/month; top-10 breakdown by browser, device family, OS, user, table - a skew suggests an environment-specific bug).
- **Other events** tab: inspect/compare individual events.

---

## 16. Symptom -> cause -> fix tables

Messages are as printed by the framework (spelling included). "Legacy" marks entries that concern
files new projects no longer have.

### 16.1 Game does not start / table cannot be created

| Symptom | Cause | Fix |
|---|---|---|
| `Undefined offset: 0 in table/table.game.php` | `getActivePlayerName()` called during `setupNewGame`, or no active player set | Do not call it in setup; make sure setup ends by activating a player (`$this->gamestate->changeActivePlayer(...)` / template's activation call) |
| `Wrong formatted data from BGA gameserver 1 (method: createGame): ...` | Generic; almost always a PHP syntax error; file and line follow the message | Fix the syntax error |
| `Propagating error from GS 1 (method: createGame): Fatal error during <game> setup: Not logged` | `getCurrentPlayerId()` / `$g_user` used in setup or in a state args function | Use `getActivePlayerId()`; there is no current player outside a user request |
| `Fatal error during creation of database ebd_<game>_<n> Not logged` | Same as above | Same |
| `... Fatal error during <game> setup: Unknow player statistic:` | `incStat()` called with an empty stat name | Pass a valid stat name |
| `... Error while processing SQL request: INSERT INTO stats ... Duplicate entry ... for key 'stats_table_id'` | Two statistics declared with the same integer id | Make stat ids unique; reload statistics configuration |
| `... Fatal error during <game> setup: BGA main website do not respond` | If other games also fail: Studio outage. Otherwise the game reaches an end state immediately | Check state definitions and transitions |
| `... (method: createGame): BGA service error` | `dbmodel.sql` syntax error; `initStat()` on a non-existent stat (or stats config not reloaded); broken state machine definition; PHP error in `setupNewGame` (e.g. indexing a non-array) | Check each; click "Reload statistics configuration"; use section 10 |
| `Table status of a starting game should be 'setup'` | Appears on Express Start of a one-player game | Ignore if the game then starts; otherwise look for PHP syntax errors (states file, game class) |
| `Warning: Invalid argument supplied for foreach() in table.game.php` followed by `Cannot unset string offsets` | A state args method returned a scalar | Always return an array |
| `Server syntax error: Warning: Invalid argument supplied for foreach() ... table.game.php` | A notification sent without an args array | Third argument must be an array: `$this->bga->notify->all('message', '', []);` |
| "The server reported an error" during table creation, nothing else | Syntax error in `gameinfos.jsonc` | Fix it, press "Reload game information"; if stuck copy a clean file from the EmptyGame project |
| `Unexpected Error : Invalid player number for this game : 4` | Player counts in game infos reduced while a higher count is still configured for your table | Set `"players": [2,3,4]` -> Reload game information -> create a table, lower it to 2 players, start, Express Stop -> set `"players": [2]` -> reload again |
| Blank page (no HTML at all) **legacy** | Syntax error in `view.php`; view class not named `view_<game>_<game>`; `getGameName()` not returning the project name | Fix naming / syntax |
| "Ooooops, this page does not exists :/", redirected to `https://studio.boardgamearena.com/1/index.php` **legacy** | Missing or misnamed `<game>.action.php`; nothing is logged | Restore / rename the file |
| HTTP Error 500 after table creation (server otherwise fine) | Table loading (`getAllDatas`) died, e.g. a `TypeError` under strict types; or **legacy** `gameoptions.inc.php` with a non-string option name | Check the exceptions log; fix types |
| `Wrong formatted data from gameserver 1 (method: createGame): JSON_ERROR_SYNTAX - Warning: Undefined array key 100 ... Unknown gamestate label: 100` | New option added but not registered through `initGameStateLabels()` (**legacy** access path) | Register it, or read options via `$this->tableOptions->get(100)` |
| `Unable to find table database (1): ebd_<game>_<n>` | Transient Studio timeout, or PHP/SQL syntax error | Reload; then check syntax |
| Cannot debug: nothing in the logs | Tracing is inactive in setup | Section 10 |

### 16.2 Game starts but a move fails

| Symptom | Cause | Fix |
|---|---|---|
| "Move recorded, waiting for update ..." forever | Request succeeded but the server sent **no notification** for the move | Send at least one notification (`notify->all` or `notify->player`) in every action |
| "Sending move to server..." then nothing, state resets; console "Unable to connect to server"; log may show `Error (2006) ... MySQL server has gone away` | Server-side infinite loop or very long computation; request timed out and the transaction was not committed | Add traces to find the loop |
| "Ajaxcall error: empty answer" **legacy** | Missing `self::ajaxResponse()` in the `.action.php` method, or argument decoding problem (`AT_base64` needs `btoa()` on the client) | Fix; or migrate to auto-wired `act*` actions |
| "Gameserver is locked by configuration" | Wrong AJAX path (e.g. another game's name in the URL) | Use the correct game name / use `performAction` |
| `Server syntax error: Fatal error: Allowed memory size of X bytes exhausted` | Infinite recursion | Fix the recursion |
| An action fires when clicking anywhere on the game area **legacy** | `dojo.connect` on a null node attaches the handler to the whole area | Check the node exists before connecting |
| "This is not your turn" | `checkAction` with current player != active player | Act from the active player's tab (arrow in the player panel); for genuine out-of-turn actions disable the check |
| "Please wait, an action is already in progress" (+ "(Generated by checkAction / X)") | A previous request is unfinished; or the click fires several handlers; or the previous action never got a notification back | Add `console.trace()` where the check is called to find duplicate handlers; ensure every action notifies, e.g. `$this->bga->notify->player($this->getCurrentPlayerId(), 'message', '');` |
| "This move is not authorized now" | Generic text from `showMoveUnauthorized()`. Console line "Move not authorized now : X" means action X is not among the current state's possible actions | Add the action to the state, or fix which state you are in |
| "This game action is impossible right now" | Action not allowed in this state (not in `possibleactions`), or the client called the wrong action name | Check state definition and the action name sent |
| "More than one possible action at this state" | `nextState()` called with a transition name that is not defined (framework cannot pick a default) | Pass an existing transition name |
| `This transition (X) is impossible at this state (N)` | `nextState()` got a state name or an undefined transition | Use a transition defined on state N |
| `Unexpected final game state (N)` | The action returned without transitioning on some branch | Make every branch transition |
| Game "spontaneously" jumps another state | Code after a `nextState(...)` call executes another transition (missing `else`/`return`) | Return right after transitioning |
| "You are not connected" after waiting; log: `Query execution was interrupted, maximum statement execution time exceeded - Request: SELECT global_id, global_value FROM global WHERE 1` | Table lock could not be obtained because of an infinite loop in the game | Check for re-entering the same state forever, loops whose counter moves the wrong way, unbounded recursion |
| 502 Bad Gateway | Same kind of loop, but in view code or a module | Same |
| `Invalid or missing substitution argument for log message: ${actplayer} ...` on entering a state | The state's args method does not return an array | Return an array |
| `Warning: count(): Parameter must be an array ... gamestate.game.php` with `implode(): Invalid arguments passed` | `setPlayersMultiactive` given a bare player id | Pass an array: `setPlayersMultiactive([$playerId], ...)` |
| Notification not received / handler never runs | No notification sent; notification sent to another player; handler not registered (legacy `dojo.subscribe` list vs promise-based auto-discovery of `notif_*`); or the extra arg was stripped on reload | Check Input/Output panel for a `<` line; check handler naming/registration; use `preserve` for args needed after reload |
| UI correct live, wrong after F5 | Change sent by notification but not reflected in `getAllDatas` | Add it to `getAllDatas` |

### 16.3 Interface hangs on load ("Application loading...")

| Symptom | Cause | Fix |
|---|---|---|
| `Javascript error: During pageload undefined no_stack_avail` | A callback name passed to an API (`dojo.connect`, `connectClass`, `dojo.subscribe`, ...) does not exist | Define the method / fix the name |
| `Javascript error: During pageload n is null` **legacy** | `dojo.place` into a container id that is not in the page | Create the container first |
| Stuck with an error in the console | JS syntax error | Read the console (F12) |
| Stuck with nothing in the console | Structural JS syntax error (missing `}` or a missing `,` between methods of a legacy object literal) | Run the file through a JS syntax checker |
| `Uncaught ReferenceError: bgagame is not defined` | Major syntax error in the game JS | Look for earlier console errors |
| `dojo.publish is not defined` or similar | Consequence of an earlier error, e.g. a malformed generated file (newlines in a tiebreaker description) or files with special characters in `img/`, or leftover game-box image files | Clean up `img/`; fix metadata strings |
| `Unexpected Syntax Error:` with no details (log full of social-connect noise) | Error in a file loaded before the game (game options / game infos), or `getAllDatas` returns objects that cannot be serialised (class instances with methods) | Validate the config files; return plain arrays |
| Interface loops with `Cannot read property 'is_ai' of undefined`, cannot reach the UI to stop | Active-player state with player id 0 | Edit DB: `global` row id 2 := a real player id (section 12); or stop via the `#!table?table=` URL |
| Red banner `Uncaught EvalError: Possible side-effect in debug-evaluate` | Known DevTools artefact | Ignore; or DevTools > Elements > `>>` > Event listeners > `error` > Remove (returns after reload) |

### 16.4 Zombie mode

| Symptom | Cause | Fix |
|---|---|---|
| `Propagating error from GS 1 (method: zombie): Not logged` | `getCurrentPlayerId()` / `getCurrentPlayerName()` used in zombie code or anything it calls (including `getGameProgression()` and its callees) | Use the player id passed to the zombie method |
| `Can't manage zombie player in this game state` **legacy** | State lacks a `zombiePass` transition in `states.inc.php`, or the game is in a state it should not be in | Add the transition / implement the zombie method for that state |
| `Wrong formatted data from BGA gameserver 1 (method: zombie):` | Undefined value in PHP during the zombie turn | Look for the warning in the replay log at the right of the table |
| `BGA gameserver 1 do not respond (method: zombie) (timeout: cluster)` | Zombie code tries to end the game | Not allowed; zombie logic must keep the game going |
| Game ends unexpectedly when a player becomes zombie | Error in zombie handling; e.g. zombie turn called again -> framework detects a loop and cancels the game. Studio emits a `ZombieTurnFailed` notification | Check the exceptions log; make the zombie method advance the state |

Current recommendation: zombies should play randomly rather than just pass; the game metadata has a "Zombie Mode level" field.

### 16.5 Deadlocks (multi-active states)

| Symptom | Cause | Fix |
|---|---|---|
| Deadlock errors in the log when two players act simultaneously (rare on Studio, shows up in production) | Type I "try-lock": second request could not lock; the framework retries up to 3 times - harmless. Type II real deadlock: two actions lock tables in opposite order (the wiki is unsure it really occurs) | (1) Set `$this->bIndependantMultiactiveTable = true;` in the constructor (uses the `playermultiactive` table; reduces but does not remove the problem). (2) At the start of every action *and* every DB-reading args method of multi-active states, lock the standard tables in a fixed order (increases Type I retries) |

```php
private function lockStandardTables(): void
{
    $this->DbQuery('SELECT global_id, global_value FROM global WHERE 1 ORDER BY global_id FOR UPDATE');
    $this->DbQuery('SELECT player_id id, player_score score FROM player WHERE 1 ORDER BY player_id FOR UPDATE');
    // only when bIndependantMultiactiveTable is true:
    $this->DbQuery('SELECT ma_player_id player_id, ma_is_multiactive player_is_multiactive FROM playermultiactive ORDER BY player_id FOR UPDATE');
}
```

### 16.6 Type juggling and language traps

| Symptom | Cause | Fix |
|---|---|---|
| PHP gives a number where you built a string | `+` is arithmetic in PHP | Concatenate with `.` |
| PHP string comparison misbehaves (e.g. hex colours) | `==` coerces numeric-looking strings | Use `===` |
| Integer DB columns / `getGameStateValue()` return strings | Normal behaviour of the DB layer | Cast: `(int) $value` |
| JS turns `1 + 1` into `"11"` | Notification args arrive as strings | `parseInt(value, 10)` |
| Last characters of a string wrong in old IE | `substr(-n)` bug | Use `slice(-n)` |
| Fatal errors after PHP upgrade | `implode` argument order; static call of non-static methods (`self::`) | See PHP 8 section of `tooling-and-migration.md` |

### 16.7 Cache, deploy and file-access problems

| Symptom | Cause | Fix |
|---|---|---|
| "I fixed it but nothing changed" | File not uploaded (sync failed), wrong reload step, or browser cache | Check the sync tool's output; apply section 14; hard reload; DevTools "Disable cache" |
| New image does not show | Browser cache; or it is a game-box/icon/publisher image | Ctrl+F5; "Reload game box image" |
| New option / stat / game info not visible | Configuration not reloaded | Use the matching Reload button on the game's management page |
| Files on the server look read-only | You changed project members (adding another developer can drop your access), or maintenance is running | Re-add **yourself** as Admin in the project's user list (never remove yourself); wait; after 1-2 hours ask on the dev forum |
| SFTP password stopped working | An SSH key was uploaded; password login is then disabled automatically | Use the key |
| SFTP sync fails with a permission error on nested folders *(wiki)* | Local permissions | `chmod -R 755 <project dir>` then force sync |
| Downloaded files are empty, error `TypeError: isDate is not a function` *(wiki)* | Bug in the Natizyskunk SFTP extension | Do **not** save the empty files (auto-upload would overwrite the server); use the satiromarra SFTP extension |
| Framework function underlined as unknown in the IDE | Stale `_ide_helper.php` / `bga-framework.d.ts` | Download fresh copies from the project's SFTP folder |
| Players report impossible bugs right after a production deploy | Old JS in open tabs against new PHP | Force-reload recipe (`cookbook.md` 15.2) |
| Deploy changes action names and real-time tables break | Open clients still call the old names | Keep old and new action names in PHP for one deploy, or deploy when no real-time table is running |
| Bad production deploy with turn-based tables created meanwhile | - | Lock table creation during risky deploys (`cookbook.md` 15.3) |
| "Unexpected error" only in production, nothing on Studio | - | Read production errors (3.4, 15); load the bug report state (8) |

---

## 17. FAQ items

- **PHP version:** games must be compatible with PHP 8.4 (other versions: wiki "Studio file reference", software versions).
- **SFTP client:** any; e.g. WinSCP on Windows, Nautilus "Connect to server" or sshfs on Linux; or the VS Code extension (see `tooling-and-migration.md`).
- **Read-only files:** see 16.7.
- **Working language:** English for identifiers, comments, interface strings and logs.
- **Translations:** done by the community after release through the collaborative translation interface; your job is to mark strings as translatable (wiki "Translations").
- **Images not updating / options, stats, infos not showing:** see section 14.
- **Copyright of images:** public-domain games need free (or self-made) art; for licensed games BGA usually supplies publisher art. BGA also provides shared images (logos, buttons, cards, meeples, decks) and Font Awesome icons (check which version BGA has installed).
- **No welcome email:** search the mailbox (and junk) for "Welcome on BGA Studio"; prefer a mainstream mail provider; use the "Welcome email not received?" link on the login page; otherwise the Studio support page <https://studio.boardgamearena.com/support>.
- **Fixing a bug in an existing game:** <https://doc.studio.boardgamearena.com/get-started/fixing-existing-project/>.

---

## 18. Unclear / verify

- **Running `debug_` functions from the chat.** Not mentioned in the sources read for this file; they document only the debug menu / toolbar bug icon. Older Studio versions accepted the function name in the table chat; verify before relying on it.
- **Toolbar vs bottom links.** The official page describes a toolbar; the wiki describes links and sections under the game area. Treat the toolbar as current.
- **`changeActivePlayer` at the end of setup.** The wiki's fix for `Undefined offset: 0` says to call `$this->gamestate->changeActivePlayer()`; the project template has its own activation call in `setupNewGame`. Follow the template of your generated project.
- **"Display recent errors from production" location.** One page says bottom of the game's Studio page ("Errors in production" block), another says the game's control panel; likely the same page.
- **`getAllTableDatas()` and the `resetInterfaceWithAllDatas` notification** in the setup re-run helper come from the wiki ("framework function"); with the modern framework `#[Debug(reload: true)]` achieves the refresh in a documented way.
- **Row "5" of `global`** as the source for a valid player id is the wiki's hint and not otherwise explained.
- **"More than one possible action at this state"**: the wiki attributes it to an undefined transition name passed to `nextState()`.
- **Log line fields** after the DB time (`c8 e0 I9 A158 V0 T0`) are not explained in the docs.

---

## Sources

- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/debug/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/logs/
- https://en.doc.boardgamearena.com/Practical_debugging
- https://en.doc.boardgamearena.com/Troubleshooting
- https://en.doc.boardgamearena.com/Studio_logs
- https://en.doc.boardgamearena.com/Tools_and_tips_of_BGA_Studio
- https://en.doc.boardgamearena.com/Studio_FAQ
- https://en.doc.boardgamearena.com/I_wish_I_knew_this_when_I_started
- https://en.doc.boardgamearena.com/BGA_Studio_Cookbook (deploy-safety recipes referenced)
- https://en.doc.boardgamearena.com/Setting_up_BGA_Development_environment_using_VSCode (sync failure entries)
