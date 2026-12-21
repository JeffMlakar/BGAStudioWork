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
| Play until I am active / play to end | Fast-forward. Play-to-end is a full-game smoke test |
| **Save 1-3 / Load 1-3** | Snapshot and restore the whole table. Save before a rare situation and replay it as often as needed |
| Load previous state | Undo the last action |
| **→State** | Jump to any state by id, for example the end-of-round or final-scoring state |
| **Bug icon** | Run your `debug_*` PHP functions (below) |
| Globals, Counters | View and edit persisted values |
| DB | phpMyAdmin for this table |
| Input / Output | Every action sent and notification received, with payloads |
| Request & SQL, Unexpected exceptions | Server logs, PHP errors and traces |
| CSS | Reload the stylesheet without reloading the page |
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

Not exercised here: turn-based mode, translation display, replays, phones, and local unit tests
(no PHP installed). The framework supports PHPUnit and Vitest tests; see
[reference/backend-libs.md](reference/backend-libs.md) section 8 and
[reference/frontend-game-interface.md](reference/frontend-game-interface.md) section 20.
