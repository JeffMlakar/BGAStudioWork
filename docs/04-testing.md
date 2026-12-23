# 4. Testing a game on Studio

All techniques here were used on the two tutorial games in this repo.

## Playing as several players from one browser

After **Express start** every seat is one of your test accounts. To act for another seat:

- **Direct URL (best for automation):** `https://studio.boardgamearena.com/tableview?table=<table id>&as=<player id>`.
  The player id is the account's numeric id, shown in `gameui.gamedatas.players` and in the URLs
  behind the red arrows.
- **Red arrow** next to a player's name in the player panel, or the player-name buttons in the
  debug toolbar: opens that player's view in a new tab.
- **Spectator:** the toolbar's Spectator button, or `&as=<id of a test account not seated at the table>`.

Each tab is a full, live client. A move made in one tab appears in the others through
notifications, which is exactly what you need to check.

Browser tabs in the background throttle timers, so animations queue up there. Reload a tab to skip
to the current position.

## The debug toolbar

At the bottom of every Studio game page. The `...` at its right end reveals hidden controls.

| Control | Use |
|---|---|
| **▶ with a number** | Play N moves automatically using your `zombie()` methods. In a multi-active state one move acts for every active player |
| Play until I am active / play to end | Fast-forward. Play-to-end is a full-game smoke test. The server finishes at once; the open tab then animates every move, so reload it or open `/table?table=<id>` to see the result |
| **Save 1-3 / Load 1-3** | Snapshot and restore the whole table. Save before a rare situation and replay it as often as needed |
| Load previous state | Undo the last action |
| **→State** | Jump to any state by id, for example the end-of-round or final-scoring state |
| **Bug icon** | Run your `debug_*` PHP functions (below) |
| Globals, Counters | View and edit persisted values |
| DB | phpMyAdmin for this table's database (see below) |
| Input / Output | Every action sent and notification received, with payloads |
| Request & SQL, Unexpected exceptions | Server logs, PHP errors and traces |
| CSS | Reload the stylesheet without reloading the page |
| Dummy translations | Reloads with every translated string wrapped in « ». Any visible game text without them is missing `_()` or `clienttranslate()`. Hidden by default: enable it in the `...` settings |
| State actions | Lists the current state's actions and submits one with parameters. Also hidden by default |
| Preloaded assets | Which images were loaded |

Only the tab where you click reloads afterwards. Other tabs show a stale picture until reloaded
(after a debug function that deals cards, an untouched tab showed 23 cards in a 13-card hand).

## Debug functions

Any public method of `Game.php` named `debug_...` appears in the bug menu, with a form for its
parameters. From the Hearts tutorial:

```php
#[Debug(reload: true)]
public function debug_setScore(int $playerNo, int $score)
{
    $this->bga->playerScore->set($playerNo, $score);
}
```

Write one for every situation that is slow to reach by playing: near the end of a round, one point
from the end of the game, an empty deck, a specific hand. They only exist on Studio.

Run them between turns. Emptying hands in the middle of a trick left the Hearts table in a position
the rules could never produce; a jump with →State recovered it.

## Scripting the game from the browser console

The game runs inside an iframe on the table page. From the top page:

```js
const w = document.querySelector('iframe').contentWindow;
const g = w.gameui;

g.player_id;                          // who this tab is
g.isSpectator;
g.gamedatas;                          // everything getAllDatas sent
g.gamedatas.gamestate.name;           // current state
g.gamedatas.gamestate.active_player;
g.gamedatas.gamestate.args;           // what getArgs sent to THIS viewer
w.document.querySelectorAll('.card'); // the game's DOM

// Send an action as this tab's player:
await g.bgaPerformAction('actPlayCard', { id: 12 });

// Send it even though the client thinks it is not allowed (forgery test):
await g.bgaPerformAction('actPlayCard', { id: 12 },
    { checkAction: false, checkPossibleActions: false });
```

`gameui` does not exist on the top page. A test that calls it there fails silently and proves
nothing: that mistake was made here once, and an "illegal move rejected" result had to be redone.

An AI agent driving Chrome does the same through its JavaScript tool. Return plain arrays and
objects from scripts; long strings are truncated and anything resembling a query string is blocked.

## The table's database (phpMyAdmin)

The toolbar's DB button opens phpMyAdmin on this table's own database, named
`ebd_<projectname>_<table id>`. The browser asks for a username and password the first time: these
are the database credentials from the welcome email, not the Studio login. An AI agent cannot type
them; sign in yourself and the agent can then work in that session. The database is still there
after the table is stopped.

What a Hearts table contains (8 tables):

| Table | Contents |
|---|---|
| `Card` | Created by the ItemManager from the `#[Item]` class, one column per field: `id`, `location`, `locationArg`, `order`, `suit`, `value`. Named after the class, which is why it must not be in `dbmodel.sql` |
| `player` | One row per seat: `player_no`, `player_id`, `player_name`, `player_color`, `player_score`, `player_score_aux`, `player_zombie`, `player_eliminated`, `player_is_multiactive`, clock columns, and more. Add your own per-player columns in `dbmodel.sql` |
| `bga_globals` | `$this->bga->globals`: `name`, `value`. Mid-trick it held one row, `TrickSuit` = `4` |
| `global` | The framework's numbered values: `global_id`, `global_value`. Observed: id 1 = current state id, 2 = active player id, 3 = move number, 4 = the game's numeric id, and each table option under its own id (101 = the passing variant) |
| `stats` | `stats_type` (your ids from `stats.jsonc`, plus the framework's own below 10), `stats_player_id` (NULL for table statistics), `stats_value` |
| `gamelog` | Every notification packet as JSON, with move id, time, a private flag and the player it was for. This is what replays are built from |
| `bga_user_preferences` | Each player's preference values |
| `replaysavepoint` | Snapshots of `gamedatas` per move and player, for replays |

Use it to see exactly what the server stored when the interface and your expectations disagree: is
the card really in that location, did the global get cleared, was the notification private. For
changing values, prefer a `debug_*` function or the Globals and Counters buttons: they are
repeatable and go through your own code. Only reading was done here; no rows were edited by hand.

## Phone width without a phone

The framework scales the game to fit the screen, so what matters is the width the game's iframe
gets. Narrow the iframe and the game re-lays itself out exactly as on a phone:

```js
const f = document.querySelector('iframe');
f.style.width = f.style.maxWidth = '390px';     // set both back to '' afterwards
```

At 390 px the Hearts tutorial shrank to about half size (zoom 0.51): everything fit, but cards
were roughly 50 px wide. A real game should arrange its layout for narrow screens instead of
relying on the automatic shrink; see [reference/frontend-art-css-mobile.md](reference/frontend-art-css-mobile.md)
section 10.

## Replays

A finished table's page (`/table?table=<id>`) has **View game replay**. Choose a player's point of
view, then step through with the controls at the top. Run at least one replay per release
candidate: a replay re-runs your notification handlers against the recorded notifications, so a
handler that depends on anything else breaks here first. Note that everything a zombie auto-play
run did is recorded as a single move.

## Turn-based mode

In the lobby (`/lobby?game=<id>`), the middle selector above the table list switches between
**Real-time** and **Turn-based**. Choose Turn-based, then Create and Express start as usual. The
choice is remembered for the next table, so set it back to Real-time afterwards.

What is different, as seen on a 4-player Hearts table:

- After Express start the browser stays on the table page ("Game in progress (No time limit)")
  instead of jumping into the game. Use **Go to game**, or open `/tableview?table=<id>`.
- There are no clocks on the player panels. The title bar has **Get back to tables list** when it
  is not your turn and an arrow button when it is.
- `this.bga.tableOptions.isTurnBased()` returns `true` on the client (`isRealTime()` `false`).
- A player who opens the table later gets the earlier moves as log lines with date and time, and a
  **Replay last moves** button that rewinds and re-plays the notifications they missed.
- The game code is the same. `&as=<playerId>`, forged-action scripting, the zombie buttons and
  play-to-end all work as in real time.

This is the mode where the reload rules matter most, because every visit is a fresh load:
`getAllDatas` must rebuild the whole position, and log lines must make sense to someone who did
not watch (see [reference/frontend-game-interface.md](reference/frontend-game-interface.md) on
history notifications losing arguments that the message does not use).

Not covered: Studio tables run in training mode with no time limit, so turn-based time limits,
timeouts and the turn notifications sent by e-mail were not seen.

## Unit tests

Optional, local, and no substitute for playing on Studio.

- **Front end** (Vitest + jsdom, needs Node): both tutorials have tests in `src/tests/`.
  Run `npm install` once, then `npm run test:frontend` in the project folder. `Game.js` exports its
  state classes for this, and `src/tests/setup.js` replaces `importEsmLib` so no BGA library is
  downloaded. Guide: [reference/frontend-game-interface.md](reference/frontend-game-interface.md) section 20.
- **Back end** (PHPUnit 13, needs PHP 8.4 and Composer, see [setup](02-setup.md)): both tutorials
  have tests in `tests/`. Run `composer install` once, then `php vendor/bin/phpunit` (or
  `npm run test:php`). They test rules as plain PHP with a small stand-in for the framework's
  `Collection` (`tests/stubs/`), with no database and no Studio table. Guide:
  [reference/backend-libs.md](reference/backend-libs.md) section 8.

To make rules testable, keep them out of code that touches the database. Reversi's `BoardManager`
takes the board as a parameter; Hearts keeps its rules in `modules/php/Cards/Rules.php` as static
functions (deck for each player count, playable cards, trick winner, points) that `CardManager`
calls. Check that a test can fail: breaking the queen's value and the follow-suit rule on purpose
made 6 of the 16 Hearts tests fail.

Test files are never uploaded: `bga_sync.py` skips `tests` folders and the test configuration.

## Test checklist

Run this before calling a game working. "Forged" means sent with the client checks switched off.

**Flow**

- [ ] A new table starts for the minimum and the maximum player count.
- [ ] Every table option value starts a table and behaves as described.
- [ ] A complete game can be played by hand for at least a few rounds.
- [ ] Play-to-end with zombies finishes the game and shows a ranking.
- [ ] The results page shows sensible statistics.

**Server authority**

- [ ] A forged illegal move by the active player is rejected with a readable message.
- [ ] A forged move by a player who is not active is rejected.
- [ ] Out-of-range and wrong-type parameters are rejected.
- [ ] After each rejection nothing changed: board, hands, scores.

**Hidden information** (check `gamedatas` and `gamestate.args` in each viewer's tab)

- [ ] An opponent's tab contains none of another player's private data.
- [ ] A spectator's tab contains none of anyone's private data.
- [ ] Legal-move lists that reveal a hand are sent as private args.

**Consistency**

- [ ] After every kind of move, reloading any tab shows the same position as before the reload.
- [ ] Other players' tabs update live without a reload.
- [ ] Private deliveries (a new hand, passed cards) reach the right player live.
- [ ] Progression goes from 0 to 100 and never jumps backwards oddly.
- [ ] On a turn-based table, a seat opened after others moved shows their moves in the log and on the board.

**Interface**

- [ ] Only the active player sees controls; they disappear after acting.
- [ ] No errors in the browser console or in "Unexpected exceptions".
- [ ] Usable at phone width (browser device toolbar, 390 px wide).

## What these checks found in the tutorials

| Game | Check | Result |
|---|---|---|
| Reversi | Forged moves: illegal square, occupied square, off board, out of turn | All rejected, board unchanged |
| Reversi | 64 zombie moves | Game ended 42-22; statistics added up to 64 discs |
| Hearts | Forged off-suit card; forged out-of-turn card | Rejected, hands unchanged |
| Hearts | Spectator's state args | **Leak found**: the official tutorial sends the active player's playable cards to everyone. Fixed with private args, see [tutorial notes](06-tutorial-notes.md) |
| Hearts | 3-player table with the passing variant off | Starts directly in play with 17 cards each |
| Hearts | Save 1, two moves, Load 1 | Position restored |
| Hearts | 5 and 6 players | 10 and 8 cards each, lowest club in play leads; a 5-player game auto-played to the end (scores 23 to 102, total 260 = 10 rounds of 26) |
| Hearts | Dummy translations | Every title, label and log line wrapped |
| Hearts | Replay of a finished game from one player's view | Loads and steps through with animations |
| Hearts | 390 px wide | Fits, at about half size |
| Both | Front-end unit tests | Reversi 5 passed, Hearts 8 passed |
| Both | PHP unit tests | Reversi 8 passed, Hearts 16 passed |
| Hearts | 4-player game auto-played to the end after moving the rules into `Rules.php` | 11 rounds; scores total 286 = 11 x 26; hearts and queen statistics match the scores |
| Hearts | Turn-based table: one move from each of three seats, each opened fresh, then Replay last moves, then play-to-end | Each seat saw the earlier plays in the log and on the table; replay re-animated them; game ended after 12 rounds, scores total 312 = 12 x 26 |

Not exercised here: turn-based time limits and e-mail notifications, and a real phone or touch input.
