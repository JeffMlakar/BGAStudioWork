# 6. Tutorial notes

BGA's two official tutorials were followed end to end in December 2026 (JavaScript track), deployed
and played on Studio. The finished projects are in `tutorials/`. This page records what each one
teaches, what had to be corrected, and what was added.

Official text: https://doc.studio.boardgamearena.com/get-started/tutorials/tutorial-reversi/ and
`.../tutorial-hearts/`.

## Reversi (`tutorials/reversijeffmlakar`)

Teaches: project layout, a custom database table, one player action, computing legal moves on the
server and sending them as state args, notifications with an animation, scores, statistics, turn
passing and game end.

| File | What to look at |
|---|---|
| `modules/php/Board/BoardManager.php` | Own table for a fixed grid; legal-move and flip computation |
| `modules/php/States/PlayDisc.php` | The complete pattern: `getArgs`, validated action, notification, zombie |
| `modules/php/States/NextPlayer.php` | Skip a player with no move; end the game when nobody can move |
| `modules/js/Game.js` | Building a board with DOM calls, click handling, a flip animation in a notification |
| `stats.jsonc`, `gameinfos.jsonc` | Minimal configuration |

Corrections made:

- **The tutorial's disc CSS and HTML do not match** (one uses `data-side`, the other `data-color`),
  so discs do not show the right face. The project here uses `data-side` throughout.
- The optional TypeScript scaffolding (`src-disabled/`, `tsconfig.json`, `rollup.config.mjs`) was
  deleted because the JavaScript track does not use it.
- The tutorial's optional unit-test section was done: 5 front-end tests (`src/tests/`) and 8 PHP
  tests (`tests/BoardManagerTest.php`: the guide's four plus gaps, a full row, a forced pass and a
  full board).

Verified on Studio: board and legal moves render; moves sync between two players' tabs; forged
illegal, occupied, off-board and out-of-turn moves are rejected; 64 automatic moves finish the
game with a correct ranking and statistics.

## Hearts (`tutorials/heartsjeffmlakar`)

Teaches: ItemManager for cards, the `bga-cards` and `bga-animations` client libraries, hidden hands,
private notifications, a simultaneous (multi-active) state, rounds, a table option, statistics,
debug functions, reverse scoring.

| File | What to look at |
|---|---|
| `modules/php/Cards/Card.php`, `CardManager.php` | Item class, two-part locations (pile + player), dealing, trick resolution |
| `modules/php/Cards/Rules.php` | The rules as pure, unit-tested functions |
| `modules/php/States/GiveCards.php` | Multi-active state: everyone passes 3 cards at once |
| `modules/php/States/PlayCard.php` | Private state args |
| `modules/php/States/EndTrick.php`, `EndRound.php`, `EndScore.php` | Automatic states, per-player private data in one notification, ending with `GameResult` |
| `modules/php/Game.php` | `getAllDatas` filtered per viewer, notification decorator, two `debug_*` functions |
| `modules/js/Game.js` | A card manager, hand / line / void stocks, selection modes, state classes |
| `gameoptions.jsonc` | A variant option and how the code branches on it |

Corrections and additions:

- **Information leak in the tutorial's design.** The tutorial returns the active player's playable
  cards as ordinary state args, which every client receives, so opponents and spectators can read
  part of that player's hand from their own browser. Found by inspecting a spectator's
  `gamestate.args`. Fixed here by returning them under `_private`, recomputing them in the action
  and the zombie method, and letting the client tolerate their absence. Re-tested: the spectator
  and inactive players now receive empty args.
- Two debug functions were added (`debug_almostEmptyHand`, `debug_setScore`) to reach the end of a
  round and the end of the game quickly.
- **Player counts other than 4.** The tutorial declares 3 to 6 players but says to always test with
  4, because it deals the full 52 cards: with 3, 5 or 6 players a card is left over, and if that
  card is the 2 of clubs the round cannot start. Here low cards are removed so the deck deals
  evenly (`Rules::REMOVED_CARDS`) and the holder of the lowest club in play leads. Tested
  with 3, 5 and 6 players.
- The leader is not forced to play that lowest club, and "hearts broken" and "shoot the moon" are
  not implemented. The tutorial stops there too; this is a teaching project, not a complete Hearts.
- The tutorial's optional unit-test section was done: 8 front-end tests (`src/tests/`) and 16 PHP
  tests (`tests/RulesTest.php`). For the PHP tests the rules were moved out of `CardManager` into
  `modules/php/Cards/Rules.php`, pure functions with no database access.

Verified on Studio with 3, 4, 5 and 6 players: passing (by hand and by zombie), follow-suit enforcement,
trick capture and scoring, a new round dealt live to each player privately, the variant switched
off, end of game at 100 points with lowest score first, statistics, save and load.

## Lessons that carry over to a real game

1. **Check every viewer's data, not just the screen.** The leak above was invisible in the
   interface. Open a spectator tab and read `gamedatas` and `gamestate.args`.
2. **Tutorial code is a starting point, not a standard.** Both tutorials contained a defect.
3. **Decide ids versus numbers once.** Both projects use player numbers everywhere and convert at
   the few framework calls that need ids.
4. **Write the zombie method with the action.** It is what makes the toolbar's auto-play work, and
   auto-play is the fastest way to reach late-game situations.
5. **Write debug functions early.** Reaching "one trick before the round ends" by hand takes
   minutes each time; a debug function takes one click.
6. **A new table is needed after schema or setup changes.** Old tables keep old data.
7. **Commit the generated skeleton first**, so the history shows what you wrote.
