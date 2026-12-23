# BGA Studio back end: main game logic (`Game.php`)

Dense reference for the server side of a Board Game Arena game. Based on the current official docs
(doc.studio.boardgamearena.com); the old community wiki is only used to explain **legacy** code.
The state machine has its own file: [backend-state-machine.md](backend-state-machine.md).

Conventions used here:

- "official" = current framework docs. "legacy" = older style you will meet in existing games; do not write new code that way.
- `$this` is the `Game` instance unless stated. Inside a state class the same APIs are reached with `$this->game->...`.
- **Unclear / verify** notes mark places where the docs are silent or contradict themselves. Nothing in this file is invented API.

## Contents

1. [Mental model](#1-mental-model)
2. [Project file layout](#2-project-file-layout)
3. [The Game class skeleton](#3-the-game-class-skeleton)
4. [`$this->bga` sub-components](#4-thisbga-sub-components)
5. [setupNewGame](#5-setupnewgame)
6. [getAllDatas](#6-getalldatas)
7. [Game progression](#7-game-progression)
8. [Players API](#8-players-api)
9. [Active players and state control from PHP](#9-active-players-and-state-control-from-php)
10. [Player actions](#10-player-actions)
11. [Notifications](#11-notifications)
12. [Translations (i18n) on the server](#12-translations-i18n-on-the-server)
13. [Database](#13-database)
14. [Globals](#14-globals)
15. [Static data: `data/` folder and material](#15-static-data-data-folder-and-material)
16. [Component factories (Deck, ItemManager, counters)](#16-component-factories-deck-itemmanager-counters)
17. [Scores, tie-breakers and game results](#17-scores-tie-breakers-and-game-results)
18. [Elimination, quitting, concede](#18-elimination-quitting-concede)
19. [Statistics](#19-statistics)
20. [Table options and user preferences](#20-table-options-and-user-preferences)
21. [Randomness](#21-randomness)
22. [Undo: savepoints and log removal](#22-undo-savepoints-and-log-removal)
23. [Exceptions](#23-exceptions)
24. [Debugging](#24-debugging)
25. [Tournament data](#25-tournament-data)
26. [Cross-table persistence (`legacy`)](#26-cross-table-persistence-legacy)
27. [Player colour preferences](#27-player-colour-preferences)
28. [Moderation of free text](#28-moderation-of-free-text)
29. [Extra classes and autoloading](#29-extra-classes-and-autoloading)
30. [Legacy-to-modern cheat sheet](#30-legacy-to-modern-cheat-sheet)
31. [Unclear / verify list](#31-unclear--verify-list)
32. [Sources](#sources)

---

## 1. Mental model

- Entry point: `modules/php/Game.php`, class `Game` in namespace `Bga\Games\<YourGameName>`, extending `Bga\GameFramework\Table`.
- **A fresh `Game` object is built for every request.** No PHP property survives between requests. Anything that must persist goes in the database: your own tables, `bga->globals`, counters, Deck/ItemManager.
- Real-time and turn-based tables are handled identically; every move is stored in the DB.
- Each request runs in one DB transaction managed by the framework. Success commits; **any exception rolls back all DB changes and discards the queued notifications** of that request.
- The framework owns the `gameSetup` (id 1) and `gameEnd` (id 99) states. Everything between is yours.
- Rules logic per state (args, actions, automatic logic, zombie) lives in state classes; `Game.php` holds setup, `getAllDatas`, progression, shared helpers, fallback actions, debug functions and DB upgrades.
- Stack: PHP 8.4; MySQL 5.7 in production, MySQL 8.0 on Studio (write SQL that works on 5.7).

## 2. Project file layout

### Modern layout

| Path | Role | After editing |
|---|---|---|
| `modules/php/Game.php` | Main game class (this document). | Nothing to reload. |
| `modules/php/States/*.php` | One class per game state (see state machine doc). Subfolders allowed if the namespace mirrors them. | Nothing to reload; new/renamed files must exist on the server and **old ones must be deleted from the server** (duplicate state id error otherwise). |
| `modules/php/**` | Any other autoloaded PHP class (PSR-4). | - |
| `modules/js/Game.js` | Front-end entry point. | F5. |
| `<gamename>.css` | Styles. | Ctrl+F5 (cache). |
| `dbmodel.sql` | `CREATE TABLE` statements for your own tables, executed before each new table is set up. Optional: delete it if libs create all tables. | Needs a new game table; production games need a migration. |
| `gameinfos.jsonc` | Game meta-information (players, colours, flags such as `db_undo_support`, `favorite_colors_support`, `is_coop`, `tie_breaker_description`, `language_dependency`). | - |
| `gameoptions.jsonc` | Table options (variants). | Special reload from the control panel. |
| `gamepreferences.json` | Per-user preferences. | Special reload from the control panel. |
| `stats.jsonc` | Statistics declaration (`table` and `player` sections). | Special reload from the control panel. |
| `data/` | Static data files readable through `bga->data` (`.json .jsonc .yaml .yml .csv .tsv .txt`). | - |
| `img/` (also `fonts/`, `sounds/`) | Assets. | Ctrl+F5; deleting files / marketing art needs control-panel actions. |
| `src/` | TypeScript/SCSS sources when used. | - |
| `misc/` | Kept in version control, not deployed to production. Max 1 MB. | - |

Files outside these locations are not version-controlled nor published; put extra PHP/JS under `modules/`.

**Unclear / verify:** the wiki file reference names the config files `gameoptions.json`, `gamepreferences.json`, `stats.json`; the official pages use `gameoptions.jsonc`, `gamepreferences.json`, `stats.jsonc`. Use whatever the generated skeleton contains.

### Legacy layout (recognise, do not create)

| Legacy file | Replaced by |
|---|---|
| `<gamename>.game.php` (root, non-namespaced class) | `modules/php/Game.php`. Autoloading of your own classes requires migrating to the namespaced entry point. |
| `<gamename>.action.php` | Autowired `act*` methods (section 10). |
| `states.inc.php` (`$machinestates` array) | `modules/php/States/` classes. Deprecated; with state classes you should not need to edit it. |
| `material.inc.php` (root, auto-included by the constructor) | Not generated any more. Static data goes in PHP classes/Managers or `data/`. Still auto-loaded if present at the root under that exact name. |
| `<gamename>.view.php`, `<gamename>_<gamename>.tpl` | Deprecated; layout is generated from JS. |
| `<gamename>.js` | `modules/js/Game.js`. |

## 3. The Game class skeleton

Main callbacks:

| Method | Purpose |
|---|---|
| `__construct()` | Call `parent::__construct()` first, then create component instances (decks, counters, item managers) and configure framework APIs (`setUseNo`, decorators, `alwaysMergePrivate`, score visibility). Must not send notifications or assume a request context. |
| `setupNewGame($players, $options = [])` | Fill the DB for a new table. Returns the first state's class name. |
| `getAllDatas(...)` | Full snapshot for the client on page load/refresh. |
| `getGameProgression()` | Integer 0..100. |
| `upgradeTableDb($fromVersion)` | Migrate running tables after a release that changes the schema. |
| `debug_*()` | Studio debug functions (section 24). |
| `act*()` | Fallback actions usable in any state (section 10). |
| `decorateNotifArgs(string $message, array $args): array` | If defined, auto-registered as a notification decorator. |
| `getSpecificColorPairings(): array` | Optional override for colour preference mapping. |
| `onConcede($concederTeam)` | Optional hook, bookkeeping only. |

```php
<?php
declare(strict_types=1);

namespace Bga\Games\MyGame;

use Bga\GameFramework\Table;
use Bga\Games\MyGame\States\PlayerTurn;

class Game extends Table
{
    public function __construct()
    {
        parent::__construct();
        // Use player numbers (seats) consistently instead of player ids:
        $this->bga->notify->setUseNo(true);
        $this->bga->playerScore->setUseNo(true);
        $this->bga->playerScoreAux->setUseNo(true);
        $this->bga->playerStats->setUseNo(true);
    }

    protected function setupNewGame($players, $options = [])
    {
        // ... generated code creating the player rows stays here ...
        $this->bga->globals->set('round', 1);
        $this->bga->tableStats->init('rounds', 0);
        $this->bga->playerStats->init('turns', 0);
        $this->activeNextPlayer();          // skeleton default: pick a first active player
        return PlayerTurn::class;           // first state
    }

    protected function getAllDatas(?int $currentPlayerNo): array { /* section 6 */ }

    public function getGameProgression() { return 0; }

    public function upgradeTableDb($fromVersion) { }
}
```

**Do not override `stGameEnd()` or `argGameEnd()`**: the table can hang on "Recording game results + computing statistics in progress...".

## 4. `$this->bga` sub-components

In `Game`: `$this->bga->X`. In a state class: `$this->bga->X` or `$this->game->bga->X`; both work. Confirmed against `_ide_helper.php`: the state base class `Bga\GameFramework\States\GameState` itself declares `public Bga $bga` and `public ?GameStateMachine $gamestate`, plus direct shortcuts `globals`, `notify`, `legacy`, `tableOptions`, `userPreferences`, `tableStats`, `playerStats`, `deckFactory`, `counterFactory`, `playerScore`, `playerScoreAux`. `Table` declares the same shortcuts plus `debug` and `gamestate`. **`db`, `data`, `logs`, `tournament` and `itemManagerFactory` exist only under `->bga`** (in both `Game` and state classes). Exact signatures of everything below: [api-signatures.md](api-signatures.md).

| Component | Purpose | Section |
|---|---|---|
| `notify` | Public/private notifications | 11 |
| `globals` | JSON key/value store for the table | 14 |
| `data` | Read files from `data/` | 15 |
| `tableOptions` | Table options, play mode, game version, language | 20 |
| `userPreferences` | Read a player's preference | 20 |
| `tableStats` / `playerStats` | Statistics | 19 |
| `deckFactory` / `itemManagerFactory` / `counterFactory` | Create persistent components | 16 |
| `db` | Queries on your own tables with bound values | 13 |
| `playerScore` / `playerScoreAux` | Built-in score and tie-breaker counters | 17 |
| `logs` | Move ids and log removal for custom undo | 22 |
| `tournament` | Tournament info and per-player tournament data | 25 |
| `legacy` | Data persisting across tables (campaigns) | 26 |
| `debug` | Automatic zombie play for tests | 24 |

### Player id versus player number

- **Player id**: account id, global across BGA. **Player number** (`player_no`): fixed seat at this table, starting at 1, assigned randomly at table creation (natural turn order).
- Official recommendation: use **player numbers** for game logic, your DB locations and notification payloads; convert to an id only when an API demands one.
- Each of `notify`, `playerScore`, `playerScoreAux`, `playerStats`, and every `PlayerCounter` defaults to **ids** and has its own `setUseNo(true)` switch. Set them all in the constructor, once, and stay consistent.
- APIs that always take **ids** regardless: `gamestate->*` (multiactive, private states, `changeActivePlayer`), `giveExtraTime`, `eliminatePlayer`, `userPreferences->get`, `legacy`, `tournament`, `logTextForModeration`, and the `player_id`/`player_id2` notification args used for name colouring.

## 5. setupNewGame

`protected function setupNewGame($players, $options = [])`

- `$players`: the players joining, keyed by player id (use `count($players)` for the player count here: `getPlayerCount()` is not valid until the player table is populated).
- Runs once per table, before anyone has loaded the page (so notifications are pointless, though allowed after players are initialised).
- **Return the class name of the first state** (`return PlayerTurn::class;`). With no return value the initial state is state id `2`.
- Typical order:
  1. Create player rows (generated skeleton code), optional colour reattribution (section 27), `reloadPlayersBasicInfos()`.
  2. `initDb()` of each counter / ItemManager you created in the constructor.
  3. Globals, your own tables, decks.
  4. `tableStats->init(...)`, `playerStats->init(...)` (after players exist).
  5. Initial scores if not 0, e.g. `$this->bga->playerScore->setAll(2, null);` (`null` = no notification).
  6. For a first state of type `ACTIVE_PLAYER`, set the active player (the skeleton calls `$this->activeNextPlayer();`).
- `legacy->set` / `setTeam` are forbidden during setup.

**Unclear / verify:** the scoped docs do not show how the generated skeleton inserts the `player` rows, and `bga->db` refuses framework tables such as `player`. Keep the skeleton's generated player-creation block untouched.

## 6. getAllDatas

- Returns the associative array from which the client rebuilds the whole interface on load/refresh (`gamedatas` on the JS side).
- Keep the generated `players` structure (it must include each player's `score`) and add your own keys.
- The framework can inject **one** of: `?int $currentPlayerNo` (null for a spectator) or `int $currentPlayerId`. Do not add unrelated parameters.
- Use that player to decide which hidden information to include. Spectators (`null` / `isSpectator()`) get public data only.
- Counters created with the factory can add themselves: `$this->energy->fillResult($result);` (signature `fillResult(array &$result, ?string $fieldName = null, ?int $currentPlayerId = null)`, see the libs reference).
- Send static material the client needs (card definitions with `clienttranslate`d names) here too.

```php
protected function getAllDatas(?int $currentPlayerNo): array
{
    $result = [];
    // ... generated 'players' block (id, score, ...) ...
    $result['board'] = $this->bga->db->getObjectList('SELECT x, y, owner_no FROM board');
    $result['hand']  = $currentPlayerNo === null ? [] : $this->getHand($currentPlayerNo); // game helper
    $result['cardTypes'] = $this->cardTypes;
    return $result;
}
```

Legacy: `getAllDatas()` without parameters, calling `$this->getCurrentPlayerId()` inside. `getCurrentPlayerId()` is now deprecated in favour of the injected parameter.

## 7. Game progression

- `getGameProgression()` returns an int from 0 to 100 (cast/round yourself).
- It is called when the game enters a state declared with `updateGameProgression: true`. **At least one state must set that flag.**
- The framework also uses progression when a player leaves or concedes, so make it meaningful.

```php
public function getGameProgression()
{
    $placed = (int) $this->bga->db->getValue('SELECT COUNT(*) FROM board WHERE owner_no IS NOT NULL');
    return (int) round($placed / 64 * 100);
}
```

## 8. Players API

Methods on `Game` (`$this->game->...` from a state).

**Active player** = whose turn it is. **Current player** = author of the HTTP request (may be inactive or a spectator). Never interchange them.

| Method | Returns / notes |
|---|---|
| `getPlayerCount()` / `getPlayersNumber(): int` | Number of players. Not usable before the player table is filled in `setupNewGame` (use `count($players)`). |
| `getPlayerNameById($playerId)` / `getPlayerNameByNo(int $playerNo): string` | Name. |
| `getPlayerColorById(int $player_id): string` | Hex colour **without** `#`. (`getPlayerColorByNo` appears in the prose docs but is **not declared in `_ide_helper.php`**: use `getPlayerColorById($this->getPlayerIdByNo($no))`, or test first.) |
| `getPlayerNoById(int $player_id): int\|string` / `getPlayerIdByNo(int $playerNo): int` | Convert id <-> seat number. `getPlayerNoById` is documented in the stub as returning the number "typed as string": cast to `int`. |
| `loadPlayersBasicInfos(): array` | Cached map keyed by **player id**; each entry has `player_name`, `player_color`, `player_no` plus framework flags. Does **not** include your custom columns. Official examples cast values (`(int)$p['player_no']`). |
| `reloadPlayersBasicInfos(): void` | Refresh that cache after changing player info during setup (e.g. colours). |
| `isSpectator()` | True when the requester is not a player at the table. |
| `getActivePlayerId(): string` | Stored active player id. Meaningful only for single-active states. Returned **as a string** (confirmed against `_ide_helper.php`): cast to `int`. Mostly unnecessary thanks to the injected `int $activePlayerId`. |
| `getCurrentPlayerId(bool $bReturnNullIfNotLogged = false): string` | Requester's id, as a string. Discouraged (the prose docs call it deprecated; the stub does not tag it but recommends the injected `int $currentPlayerId` in actions and `getAllDatas`). Never valid in `getArgs`, `onEnteringState` or `zombie`. |
| `isCurrentPlayerZombie(): bool` | Discouraged by the prose docs (not tagged deprecated in the stub). Throws if the current player is a spectator. Zombie decisions belong in the `zombie` callbacks. |

Turn order (natural order = `player_no`; never modify `player_no`; store custom orders in your own column or a global):

| Method | Returns |
|---|---|
| `getNextPlayerTable()` | Map `playerId => nextPlayerId`, wrapping; extra key `0` => first player. |
| `getPrevPlayerTable()` | Map `playerId => previousPlayerId`; no `0` key. |
| `getPlayerAfter($playerId)` / `getPlayerBefore($playerId)` | Neighbour id in natural order. |
| `getPlayerNoAfter(int $playerNo): int` / `getPlayerNoBefore(int $playerNo): int` | Neighbour seat number. **Not declared in `_ide_helper.php`** (only the id-based `getPlayerAfter(int $playerId): int` / `getPlayerBefore(int $playerId): int` are): test before relying on them. |
| `createNextPlayerTable($players, $bLoop = true)` | Next-player map for an arbitrary ordered list of ids; does not change stored order. With `$bLoop = false` the last maps to `null`. Key `0` => first of the list in both modes. `createNextPlayerTable([3000,2000,1000], false)` gives `[3000=>2000, 2000=>1000, 1000=>null, 0=>3000]`. |

Thinking time:

| Method | Notes |
|---|---|
| `giveExtraTime($playerId, $specificTime = null)` | Adds reflection time in real-time games (no effect in turn-based). Takes a player **id**. Default amount follows table speed (preferred); an explicit value is in seconds and is not scaled. Clock is capped at the table maximum. Call it when a player is about to start/continue a turn. |

## 9. Active players and state control from PHP

State objects themselves are covered in the state machine doc; this is the API surface (`$this->gamestate` in `Game`, `$this->game->gamestate` in a state class; `activeNextPlayer` etc. are on `Game`).

### Single active player

| Call | Effect |
|---|---|
| `activeNextPlayer(): int\|string` / `activePrevPlayer(): int` | Make the next/previous player in natural order active and return the new active player id (confirmed against `_ide_helper.php`). Cast it: `(int)$this->game->activeNextPlayer()`. |
| `gamestate->changeActivePlayer($playerId)` | Make a specific player active. |

Both must be followed by a state transition within the same request so clients learn about the change. You cannot change the active player while staying in an `ACTIVE_PLAYER` state: do it in a `GAME` state.

### Multiple active players

| Call | Effect / return |
|---|---|
| `gamestate->setAllPlayersMultiactive()` | Activate every eligible player and notify clients. Call in `onEnteringState` of the multiactive state. |
| `gamestate->setPlayersMultiactive($players, $nextState, $bInactivePlayersNotOnTheList = false)` | Activate listed ids. Others unchanged unless 3rd arg is `true` (then they are deactivated). Empty list => nobody active => goes to `$nextState`. Returns `bool`: whether a state transition happened. |
| `gamestate->setPlayerNonMultiactive($playerId, $nextState)` | Deactivate one player; when nobody is left active, go to `$nextState`. Returns whether a transition happened. |
| `gamestate->setAllPlayersNonMultiactive(string $next_state): bool` | Deactivate everybody and go to the target. The stub types this parameter `string` only (transition name or class name; an int id would be a type error under `strict_types`). |
| `gamestate->getActivePlayerList()` | Active ids **as strings**: `[]` in GAME, one in ACTIVE_PLAYER, the active subset in MULTIPLE_ACTIVE_PLAYER. |
| `gamestate->isPlayerActive($playerId)` | Works for any state type. |
| `gamestate->isMultiactiveState(): bool` | Is the main state multiactive. |
| `gamestate->updateMultiactiveOrNextState($nextStateIfNone)` | Only for older code that edits activity directly: notifies clients or moves on if nobody is active. The setters above already do this. |
| `stMakeEveryoneActive()` | Legacy state action that just calls `setAllPlayersMultiactive()`. |

`$nextState` accepts a **transition name, a state id, a state class name, or a callable returning one of those** (stub type `int|string|callable` for `setPlayersMultiactive`, `setPlayerNonMultiactive` and `updateMultiactiveOrNextState`; `setAllPlayersNonMultiactive` is `string` only).

Deadlocks: for production games with *confirmed* DB deadlocks in multiactive play, set `$this->bIndependantMultiactiveTable = true;` in the constructor (activity tracked in a separate table). Advanced; not a default.

### Transitions and inspection

| Call | Notes |
|---|---|
| return value of a state callback | Preferred: `return OtherState::class;` or an int id from `onEnteringState` / `act*` / `zombie`. Processed after the callback returns. A helper's result must be *returned up the call chain*; calling a helper alone does nothing. |
| `gamestate->nextState($transition = '')` | Follows a **named transition** declared in the current state's `transitions` map. It does **not** accept ids or class names. Empty argument requires exactly one declared transition. |
| `gamestate->jumpToState(int\|string $next_state): void` | Jump to a state id or class, bypassing transitions. For exceptional dispatch/recovery only. One parameter only (confirmed against `_ide_helper.php`; no `$bWithActions`). |
| `gamestate->reloadState()` | Re-read state from DB (needed after `undoRestorePoint()` if you do not transition immediately). |
| `gamestate->getCurrentMainState()` | Descriptor of the main state (ignores private states). Read `->name`; `->toArray()` gives the array form. |
| `gamestate->getCurrentMainStateClass()` | The state class instance. |
| `gamestate->getCurrentMainStateId()` | Main state id. |
| `gamestate->getCurrentState($playerId)` / `getCurrentStateClass($playerId)` / `getCurrentStateId($playerId)` | Same, but for a given player, taking their private state into account. |
| `checkAction($actionName, $bThrowException = true)` | Is the *current player* allowed to do this action now (active + action possible). Automatic for autowired actions; only call manually for hand-dispatched actions, before touching data. With `false`, returns `false` instead of throwing. |
| `gamestate->checkPossibleAction(string $action_name): void` | (Signature confirmed against `_ide_helper.php`: one parameter, no return value; it throws on failure.) Only checks the action belongs to the current state; does **not** check the requester is active, a real participant, or non-eliminated. Use for out-of-turn actions and add your own checks. |

Legacy: `$this->gamestate->state()` (array with `['name']`) and `state_id()` are replaced by the `getCurrentMainState*` accessors.

### Private parallel state API

All on `gamestate`; `$playerId` values are ids. Details and example in the state machine doc.

| Call | Effect |
|---|---|
| `initializePrivateStateForAllActivePlayers()` | Put every active player in the master state's `initialPrivate` state. |
| `initializePrivateStateForPlayers($playerIds)` / `initializePrivateState($playerId)` | Same for a subset / one player. |
| `nextPrivateStateForAllActivePlayers($transition)` | Follow a private transition for all active players. |
| `nextPrivateStateForPlayers($playerIds, $transition)` / `nextPrivateState($playerId, $transition)` | Same for a subset / one player. The target must be another private state; a state class name is accepted. |
| `setPrivateState($playerId, $newStateId)` | Direct set, bypassing transitions. Exceptional use. |
| `unsetPrivateStateForAllPlayers()` / `unsetPrivateStateForPlayers($playerIds)` / `unsetPrivateState($playerId)` | Clear private state; the player is then handled by the main state. |
| `getPrivateState($playerId)` | Deprecated (returns an array); use `getCurrentState($playerId)`. |

Stub types (confirmed against `_ide_helper.php`): `nextPrivateState(int $playerId, int|string $transition)`, `nextPrivateStateForPlayers(array $playerIds, int|string $transition)`, `nextPrivateStateForAllActivePlayers(int|string $transition)`: the target may be a transition name, a state id, or a state class name. `setPrivateState(int $playerId, int|string $newStateId)` takes an id or a class name.

Initialisation and private transitions can run the target state's callbacks. Activate players *before* initialising their private states.

## 10. Player actions

### Declaring

- An action is a public method whose name starts with `act`. The client calls it by name: `this.bga.actions.performAction('actSelectTile', { tileId: 12 })` (older JS: `bgaPerformAction`).
- In a state class, mark it `#[PossibleAction]` (`use Bga\GameFramework\States\PossibleAction;`). That attribute is what makes the action legal in that state.
- If the current state class has no such action, the framework looks for an `act*` method on `Game`: use that for actions valid in any state.
- Autowiring: request fields are matched to **PHP parameter names**; scalars `int`, `float`, `bool`, `string` are converted from the declared type with no attribute needed.
- The automatic check (state allows the action + requester is active) runs before your code. An action cannot return data to the client: it either succeeds (state change and/or notifications) or throws.
- Return value: nothing, or the next state (class name / int id), exactly like `onEnteringState`.

### Injected ("magic") parameters

Matched by name; never sent by the client.

| Parameter (camelCase or snake_case) | Value | Valid in |
|---|---|---|
| `array $args` | Result of the current state's `getArgs()` | act, onEnteringState, zombie |
| `int $activePlayerId` / `$active_player_id` | Active player id (may differ from requester) | ACTIVE_PLAYER states only |
| `int $activePlayerNo` / `$active_player_no` | Active player seat number | ACTIVE_PLAYER states only |
| `int $currentPlayerId` / `$current_player_id` | Requester's id | actions |
| `int $currentPlayerNo` / `$current_player_no` | Requester's seat number | actions |

A bare `$playerId` is **not** a current-player magic parameter in an action (it is in private-state `getArgs`/`onEnteringState` and in `zombie`). In multiactive states never use the `active*` parameters; use `current*`.

### Parameter attributes

Namespace `Bga\GameFramework\Actions\Types`. Every attribute accepts an optional `name` to read a differently named request field.

| Attribute | Signature | Notes |
|---|---|---|
| `BoolParam` | `(?string $name = null)` | - |
| `IntParam` | `(?string $name = null, ?int $min = null, ?int $max = null)` | Inclusive bounds on the value. |
| `FloatParam` | `(?string $name = null, ?float $min = null, ?float $max = null)` | Inclusive bounds. |
| `StringParam` | `(?string $name = null, ?bool $alphanum = false, ?bool $alphanum_dash = false, ?bool $base64 = false, ?array $enum = null)` | `alphanum`: ASCII letters, digits, `_`, space. `alphanum_dash`: also `-`. `enum`: whitelist. |
| `IntArrayParam` | `(?string $name = null, ?int $min = null, ?int $max = null)` | Bounds apply to the **number of entries**, not their values. Client sends a JS array. Optional/empty list: declare `#[IntArrayParam] ?array $ids` and treat `null` as `[]`. |
| `JsonParam` | `(?string $name = null, ?bool $associative = true, ?bool $alphanum = true, ?string $class = null)` | Client sends `JSON.stringify(...)`. Default decodes objects to associative arrays (`associative: false`/`null` => objects). Default `alphanum` check restricts string keys and values to letters, digits, `_`, `-`, space; turning it off means you validate. `class:` maps each object to a data class (also inferred from a class-typed parameter). |

```php
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\Actions\Types\{IntParam, IntArrayParam, StringParam, JsonParam};
use Bga\GameFramework\UserException;

#[PossibleAction]
public function actPlaceTile(
    #[IntParam(name: 'id')] int $tileId,
    #[IntParam(min: 1, max: 5)] int $column,
    #[StringParam(enum: ['normal', 'flipped'])] string $side,
    int $activePlayerNo,
    array $args,
) {
    if (!in_array($tileId, $args['placeableIds'], true)) {
        throw new UserException(clienttranslate('You cannot place this tile'));
    }
    // ... update DB, notify ...
    return NextPlayer::class;
}
```

Attributes validate shape only. Always validate ownership, legality, duplicates and game rules yourself.

### Out-of-turn actions

```php
use Bga\GameFramework\Actions\CheckAction;

#[PossibleAction]
#[CheckAction(false)]                       // skip the automatic "is active" check
public function actChangeMind(int $currentPlayerId): void
{
    $this->game->gamestate->checkPossibleAction('actChangeMind');
    // verify: is a real, non-eliminated player; has actually chosen; etc.
    $this->game->gamestate->setPlayersMultiactive([$currentPlayerId], ResolveChoices::class);
}
```

Client side must match: `this.bga.actions.performAction('actChangeMind', {}, { checkAction: false, checkPossibleActions: true });`

**Verified on Studio (Tanimos, December 2026):** `#[PossibleAction]` together with `#[CheckAction(false)]` on a state-class method works in an `ACTIVE_PLAYER` state: a player who is not active can call it, `int $currentPlayerNo` / `$currentPlayerId` is the requester, and returning nothing stays in the state. The method must exist on every state in which the action should be possible. The client call that worked: `performAction('actX', {...}, { checkAction: false, checkPossibleActions: false, lock: false })`. Whether `#[PossibleAction]` could be left out was not tried. See `docs/09-field-notes-tanimos.md`.

### Legacy action plumbing (for reading old code)

`<game>.action.php` held one bridge method per action: `setAjaxMode()`, then `getArg($name, $type, $mandatory = false, $default = null, $argTypeDetails = [], $bCanFail = false)` with types `AT_int`, `AT_posint`, `AT_float`, `AT_bool`, `AT_enum`, `AT_alphanum`, `AT_alphanum_dash`, `AT_numberlist` (`1,4;2,3`), `AT_base64`, `AT_json`; `isArg($name)`; then a call into the game class and `ajaxResponse()`. The game method started with `$this->checkAction('actX')` and ended with `$this->gamestate->nextState('transition')`. Number lists were passed as `"1;2;3"` strings and exploded in PHP. All of this is replaced by typed autowired `act*` methods.

## 11. Notifications

`$this->bga->notify`. Send them **after** updating game data.

| Method | Notes |
|---|---|
| `all(string $notifName, string\|NotificationMessage $message = '', array $args = []): void` | To all players and spectators. `$notifName` picks the JS handler. `$message` is the log line; empty string = no log entry, interface update only. |
| `player(int $playerIdOrNo, string $notifName, string\|NotificationMessage $message = '', array $args = []): void` | To one player (must be a player at the table, never a spectator). Target is an id unless `setUseNo(true)`. |
| `setUseNo(bool $useNo): void` | `player()` targets and `_private` keys become player numbers. Does not convert ids inside your own args. Also governs `_private` keys in state `getArgs`. |
| `addDecorator(callable $fn)` | `fn(string $message, array $args): array` returning the modified args. A `decorateNotifArgs` method on `Game` is registered automatically. |
| `alwaysMergePrivate()` | Call in the constructor: private data is merged into each recipient's top-level args instead of `args._private`, for notifications **and** state args. Per-array alternative: `'_merge_private' => true`. |
| `doNotWriteNextNotificationsToDatabase` (public flag) | When set, later notifications in this request are not persisted. `logs->remove()` sets it. (From the prose docs; the flag is not declared on `Notify` in `_ide_helper.php`.) |

`Bga\GameFramework\NotificationMessage(string $message, array $args = [])` can replace the message string; then put the args inside it and leave `$args` empty.

### Reserved argument keys

| Key | Meaning |
|---|---|
| `player_name` + `player_id` | Name rendered in the player's colour. Second player: `player_name2` + `player_id2`. `player_id*` are always **ids**, even in number mode. |
| `i18n` | List of arg names whose values must be translated client-side (values must have been marked with `clienttranslate`). Never list player names or numbers. |
| `_private` | Map `playerIdOrNo => array|NotificationMessage` delivered only to that player. |
| `_merge_private` | `true` merges the recipient's private entry into the top level. |
| `preserve` | List of arg names to keep in stored log history (others not used by the message are stripped). |
| `separator` | Map `argName => 'and' \| 'or' \| custom string` for joining an i18n array arg (section 12). |
| nested `['log' => ..., 'args' => [...]]` | An arg value of this shape is formatted recursively by the client. |

### Public plus private data in one notification

```php
$this->bga->notify->all('cardDrawn', clienttranslate('${player_name} draws a card'), [
    'player_id'   => $this->getPlayerIdByNo($playerNo),
    'player_name' => $this->getPlayerNameByNo($playerNo),
    'playerNo'    => $playerNo,
    '_private'    => [
        $playerNo => ['card' => $card],   // JS: args._private.card (or args.card when merged)
    ],
]);
```

Different log text for the owner: make the private entry a `NotificationMessage`. Private fields are referenced as `${_private.field}` (or `${field}` when merging is on):

```php
use Bga\GameFramework\NotificationMessage;

'_private' => [
    $playerNo => new NotificationMessage(clienttranslate('You draw ${_private.tile_name}'), [
        'tile' => $tile, 'tile_name' => clienttranslate('Garden'), 'i18n' => ['tile_name'],
    ]),
],
```

Private-only update: `$this->bga->notify->player($playerNo, 'handUpdated', '', ['tiles' => $hand]);`

### Decorators

Register in the constructor after `parent::__construct()`. They run for `notify->all` / `notify->player`, including private arg arrays, and let you send only ids:

```php
$this->bga->notify->addDecorator(function (string $message, array $args): array {
    if (isset($args['playerNo']) && !isset($args['player_name']) && str_contains($message, '${player_name}')) {
        $args['player_name'] = $this->getPlayerNameByNo($args['playerNo']);
        $args['player_id']   = $this->getPlayerIdByNo($args['playerNo']);
    }
    return $args;
});
```

### Timing, limits and gotchas

- Notifications are queued and delivered when the request completes successfully (after its state transitions). An exception drops them.
- Allowed from: action methods, `onEnteringState`, `setupNewGame` (after players exist). **Forbidden** in constructors and in read-only methods such as `getArgs`.
- State changes send their own framework notifications; you only handle your custom ones.
- One serialized packet is limited to **128 KiB**; several notifications can share a packet. Send deltas, not whole game dumps. Keep log messages as text; render HTML on the client.
- **Move id:** only public notifications give the action a move id. An action that sends only private notifications has none; add a public `notify->all('x', '')` if you need one (replays, undo).
- Private and public channels are stored separately; on log restore, private entries come before public ones, so do not rely on interleaving.
- On page reload, history rebuilds the log **without calling your handlers** and with most non-message args stripped; use `preserve` for fields your custom log formatter needs. The board must be rebuilt from `getAllDatas`, never from history.
- Use **single-quoted** PHP strings for messages containing `${...}`; double quotes would interpolate. Supply every placeholder referenced.
- Score and counter changes notify by themselves (sections 16, 17).

Legacy: `$this->notifyAllPlayers($name, $msg, $args)` and `$this->notifyPlayer($playerId, $name, $msg, $args)` on `Game` are deprecated and **bypass decorators**. The legacy `_private => ['active' => [...]]` shortcut in state args targeted the active player(s); modern code keys `_private` by player.

## 12. Translations (i18n) on the server

`clienttranslate($string)` returns its argument unchanged; it is only a marker for the translation scanner. Translation happens on the client. Rules:

- The argument must be a **string literal**. `clienttranslate($var)` is useless: mark the literal where it is defined, pass the variable later.
- Translate full sentences with `${placeholders}`; never concatenate translated fragments or build strings dynamically inside the call.
- Use it for state descriptions, material names/tooltips, notification messages, translatable notification args and `UserException` messages. Do not translate technical/system error messages, player names or numbers.
- Do not store translatable strings in the DB: store a code and map it to the `clienttranslate`d literal in PHP.
- Material names sent via `getAllDatas` are translated in JS with `_(card.name)`.

Translatable argument:

```php
$this->bga->notify->all('scoreCard', clienttranslate('${player_name} scores ${points} point(s) with ${card_name}'), [
    'player_id' => $playerId, 'player_name' => $name,
    'points' => $points,
    'card_id' => $cardId,                              // stable id for client logic
    'card_name' => $this->cardTypes[$type]['name'],    // defined with clienttranslate(...)
    'i18n' => ['card_name'],
]);
```

Translated list: an array arg listed in `i18n` is translated entry by entry and joined via `separator`: `'and'` / `'or'` give a comma list with a localised final conjunction; any other string (e.g. `' / '`) is used verbatim between all entries.

```php
'resourceNames' => [clienttranslate('Wood'), clienttranslate('Stone')],
'i18n' => ['resourceNames'],
'separator' => ['resourceNames' => 'and'],
```

The same `i18n` mechanism works in state `getArgs()` for description placeholders.

## 13. Database

### Model rules

- `dbmodel.sql` creates your tables; framework tables (`player`, `global`, `stats`, `gamelog`, all `bga_*`) exist by default. **Never alter their schema and never query them directly**: use the framework APIs (players, scores, globals, stats). Inspect them with the Studio "Go to game database" button or the debug toolbar.
- Store only dynamic data. Static data lives in PHP/`data/`. No translatable strings in the DB.
- One Manager class per table, the only place issuing SQL for it.
- Libraries (ItemManager, PlayerCounter, TableCounter) create their own storage via `initDb()`, so you may need no custom table at all.

### `$this->bga->db`

Works on your own tables only (framework tables are rejected). All methods take `($sql, $params = [])`. `$params` is a zero-indexed list for `?` placeholders or an associative array for `:name` placeholders; values may be string, int, float, bool or null. Placeholders bind **values only**: table and column names must be literal SQL (or picked from a fixed whitelist). For `LIKE`, put wildcards in the bound value (escape literal `%`/`_` yourself).

| Method | Returns |
|---|---|
| `execute($sql, $params = [])` | `void`. For INSERT / UPDATE / DELETE / REPLACE. |
| `getValue($sql, $params = [])` | One column of at most one row: `string`, or `null` (SQL NULL or no row). |
| `getObject($sql, $params = [])` | At most one row as assoc array, or `null`. |
| `getObjectList($sql, $params = [])` | Zero-indexed list of assoc rows. |
| `getSingleValueList($sql, $params = [])` | List of values; select exactly one column. |
| `getCollection($sql, $params = [])` | Map keyed by the first selected column; each value is the whole row. |
| `getSingleValueCollection($sql, $params = [])` | Map first column => second column; select exactly two columns. |
| `getLastInsertId()` | `int` id generated by the last insert (throws if beyond PHP int range). Call right after the insert. |
| `getNumAffectedRows()` | `int` rows affected by the last operation. Read before the next query. |

Gotchas: read methods **throw** if the result exceeds the method's row/column shape. List/collection methods return `[]` on no match. **All fetched values are strings or null**: cast. Duplicate keys in a collection silently overwrite earlier rows.

```php
$this->bga->db->execute(
    'UPDATE tile SET tile_location = :loc WHERE tile_id = :id',
    ['loc' => $location, 'id' => $tileId],
);
$row   = $this->bga->db->getObject('SELECT tile_id, tile_location FROM tile WHERE tile_id = ?', [$tileId]);
$byId  = $this->bga->db->getCollection('SELECT tile_id, tile_type FROM tile WHERE tile_owner = ?', [$playerNo]);
$count = (int) $this->bga->db->getValue('SELECT COUNT(*) FROM tile WHERE tile_location = ?', ['board']);
```

### Legacy DB helpers on `Game` (deprecated)

| Legacy | Modern equivalent |
|---|---|
| `DbQuery($sql)` | `execute()` for writes (now returns void), a read method for SELECT. |
| `getUniqueValueFromDB($sql)` | `getValue()` |
| `getCollectionFromDB($sql, $bSingleValue = false)` | `getCollection()`, or `getSingleValueCollection()` for the single-value form. |
| `getNonEmptyCollectionFromDB($sql)` | `getCollection()` + throw yourself when empty. |
| `getObjectFromDB($sql)` | `getObject()` |
| `getNonEmptyObjectFromDB($sql)` | `getObject()` + throw on `null` (legacy threw on zero or several rows). |
| `getObjectListFromDB($sql, $bUniqueValue = false)` | `getObjectList()`, or `getSingleValueList()` for the unique-value form. |
| `getDoubleKeyCollectionFromDB($sql, $bSingleValue = false)` | No direct equivalent: `getObjectList()` then group in PHP. |
| `DbGetLastId()` | `getLastInsertId()` |
| `DbAffectedRow()` | `getNumAffectedRows()` |
| `escapeStringForDB($s)` | Not needed: bind parameters. |

Legacy code builds SQL by string concatenation; never do that in new code.

### Upgrading running tables

```php
public function upgradeTableDb($fromVersion)
{
    if ($fromVersion <= 2412011200) {   // guard on the game version the running table uses (number is illustrative)
        $this->applyDbUpgradeToAllDB('ALTER TABLE DBPREFIX_tile ADD tile_flipped TINYINT NOT NULL DEFAULT 0');
    }
}
```

- Prefix every affected table name with `DBPREFIX_` in that SQL. The framework applies it to the live table and its undo savepoint copy.
- Mirror the change in `dbmodel.sql` for new tables.
- Test with a debug function calling `$this->upgradeTableDb($version)`.

## 14. Globals

`$this->bga->globals`: JSON values stored in the `bga_globals` table for the current table. **Every call hits the DB (no cache).**

| Method | Notes |
|---|---|
| `set(string $name, mixed $value): void` | Create/replace. Key max 50 chars; use constants. Value: scalar, array or JSON-serialisable object (no closures, no cycles). |
| `get(string $name, mixed $defaultValue = null, ?string $class = null): mixed` | Default when the key is absent. Stored objects come back as `stdClass` unless `class: MyClass::class` is given (constructor parameter names must match the stored properties). |
| `getAll(string ...$names): array` | Map name => value. No args = everything. Missing keys are simply absent. |
| `has(string $name): bool` | True even if the stored value is `null`. |
| `inc(string $name, int $step): int` | Adds to an existing int, returns the new value. Throws if the key is absent or not an int. Negative to subtract. |
| `delete(string ...$names): void` | No args = deletes nothing. |

```php
class PendingChoice {
    public function __construct(public ?int $playerNo = null, public array $cardIds = []) {}
}
$this->bga->globals->set('pendingChoice', new PendingChoice($playerNo, [3, 8]));
$choice = $this->bga->globals->get('pendingChoice', class: PendingChoice::class);
$round  = $this->bga->globals->inc('round', 1);
```

Legacy "game state values": `initGameStateLabels([...])` in the constructor plus `setGameStateInitialValue`, `getGameStateValue`, `setGameStateValue`, `incGameStateValue` (listed in the legacy Table wiki page, which is outside the pages summarised here; integer values registered under labels). Use `bga->globals` and `bga->tableOptions` instead. Framework-owned numeric globals must not be read as options: use `isTurnBased()`/`isRealTime()` instead of 200, `getGameLanguage()` instead of 207, `getGameVersion()` instead of 300. For a numeric value that the UI must display, prefer a TableCounter/PlayerCounter (auto-notifies).

## 15. Static data: `data/` folder and material

`$this->bga->data` reads files under `<project>/data/` (and subfolders). Only `.json`, `.jsonc`, `.yaml`, `.yml`, `.csv`, `.tsv`, `.txt` are bundled.

| Method | Notes |
|---|---|
| `loadFile(string $relativePath): string` | Raw contents. Path relative to `data/`, `/` separators. Throws `Bga\GameFramework\SystemException` on invalid path or missing/unreadable file. Parsing is up to you. |
| `loadJson(string $relativePath): mixed` | Same path rules. `.jsonc` allows comments and trailing commas; other extensions are strict JSON. Objects become assoc arrays. Invalid input throws `JsonException`. |

```php
$cards = $this->bga->data->loadJson('cards/base.jsonc');
```

Material defined in PHP: a property or a Manager class, with display strings wrapped in `clienttranslate`:

```php
$this->cardTypes = [1 => ['name' => clienttranslate('Fire Dragon'), 'cost' => 3]];
```

**Unclear / verify:** a `data/` JSON file cannot contain `clienttranslate()` calls, and the scoped docs do not say how strings in data files get picked up for translation. Keep translatable names in PHP unless verified.

Legacy `material.inc.php`: a root-level file auto-included by the game constructor that assigns `$this->xxx = [...]` and `define()`s constants (guarded with `if (!defined(...))` because it is included several times). To vary material by option the wiki overrides `protected function initTable()` (called before every action, with DB access available, unlike the constructor). You can still `require 'material.inc.php';` from `modules/php` manually in the constructor.

## 16. Component factories (Deck, ItemManager, counters)

Create all components in the `Game` constructor after `parent::__construct()`, store them in declared properties, and call their `initDb` in `setupNewGame`.

| Factory call | Returns / notes |
|---|---|
| `deckFactory->createDeck(string $tableName): Deck` | `Bga\GameFramework\Components\Deck` bound to a table **you define in `dbmodel.sql`** (standard Deck columns such as `card_id`, `card_type`, `card_type_arg`; see the Deck reference). Use its own shuffle/pick/move API. |
| `itemManagerFactory->createItemManager(string $className, ?callable $classNameResolver = null, array $locations = [], ?callable $dbUpdateCallback = null, ?callable $countChangeCallback = null): ItemManager` | Persists instances of a class annotated `#[Item]` with `#[ItemField]` properties; creates its table itself. `$classNameResolver(row\|null)` returns the subclass to instantiate (or null for the base class). `$locations`: `ItemLocation` definitions. `$dbUpdateCallback(table, rowsById, 'INSERT'\|'UPDATE')`. `$countChangeCallback(table, countsByEncodedLocation)`. |
| `counterFactory->createTableCounter(string $name, ?int $min = 0, ?int $max = null): TableCounter` | One value for the table. |
| `counterFactory->createPlayerCounter(string $name, ?int $min = 0, ?int $max = null, CounterVisibility\|callable $visibility = CounterVisibility::VISIBLE, bool $useNo = false, ?bool $strict = null): PlayerCounter` | One value per player. |

Counter notes: default min 0, no max; pass `null` to remove a bound. Names unique per counter type. `CounterVisibility` (`Bga\GameFramework\Components\Counters\CounterVisibility`) is `VISIBLE`, `SELF` or `HIDDEN`, or a zero-argument callable returning one (evaluated at each check). `$useNo` selects player numbers; `$strict` (reject non-players) defaults to on with numbers, off with ids. Counters notify the front end automatically. Do not create counters named `player_score` or `player_score_aux`.

```php
$this->round  = $this->bga->counterFactory->createTableCounter('round', min: 1);
$this->energy = $this->bga->counterFactory->createPlayerCounter('energy', useNo: true);
$this->cards  = $this->bga->deckFactory->createDeck('card');
```

Full APIs are in the libs pages (ItemManager, PlayerCounter, TableCounter) and the Deck wiki page; not repeated here.

## 17. Scores, tie-breakers and game results

`$this->bga->playerScore` (column `player.player_score`) and `$this->bga->playerScoreAux` (`player.player_score_aux`) are built-in `PlayerCounter`s: start at 0, no min/max, ids by default (`setUseNo(true)` for seat numbers).

| Method | Notes |
|---|---|
| `get(int $playerIdOrNo): int` | - |
| `set(int $playerIdOrNo, int $value, ?NotificationMessage $message = new NotificationMessage()): int` | Returns the new value. |
| `inc(int $playerIdOrNo, int $inc, ?NotificationMessage $message = new NotificationMessage()): int` | Signed delta; returns the new value. |
| `setAll(int $value, ?NotificationMessage $message = new NotificationMessage()): int` | Same value for everyone. |
| `getAll(): array` | All values keyed by id or number. |
| `getMin(): int` / `getMax(): int` | Lowest / highest current value among players (not the configured bounds). |
| `setVisibility(CounterVisibility\|callable $visibility)` | e.g. `CounterVisibility::HIDDEN` for hidden scores, or a callback for scores hidden until end of game. |

The `$message` argument: default (empty `NotificationMessage`) updates the client score counter silently; pass a `NotificationMessage` for a log line (the counter supplies args such as `${player_name}` and `${inc}`); pass `null` for **no notification at all** (use in `setupNewGame`).

```php
use Bga\GameFramework\NotificationMessage;
$this->bga->playerScore->inc($playerNo, 3, new NotificationMessage(clienttranslate('${player_name} gains ${inc} points')));
```

Ranking rules:

- Default: higher `player_score` ranks first; ties broken by higher `player_score_aux`; equal on both = tie.
- The results screen shows the aux score when main scores tie; describe it with `"tie_breaker_description"` in gameinfos. Several ordered tie-breakers: pack them into one integer and configure `tie_breaker_split` (game meta-information doc).
- Ending the game: the last state of yours (typically an `EndScore` GAME state) returns state id `99`, **or** returns a `GameResult` for anything but default ranking.

`use Bga\GameFramework\GameResult\GameResult;`

| Return from the final state's `onEnteringState` | Meaning |
|---|---|
| `return 99;` | Default ranking from the player table. |
| `GameResult::individualRanking(reverseScore: true)` | Lowest score wins. |
| `GameResult::individualRanking(reverseScoreAux: true)` | Only the tie-breaker is reversed. Both flags may be combined. |
| `GameResult::individualRanking($players, reverseScore: true)` | Explicit list of `Bga\GameFramework\GameResult\Player(id:, name:, color:, score:, scoreAux:)` objects **or player ids**, e.g. to convert legacy negative scores on running tables. |
| `GameResult::coop(score: $teamScore, win: $bool)` | Full co-op (`"is_coop": 1` in gameinfos). Without an explicit result: shared score > 0 = win, <= 0 = loss. |
| `GameResult::solo(score: $s, win: $bool)` | Solo play with a win condition separate from the displayed score. |

Exact factory signatures (confirmed against `_ide_helper.php`; these three are the only factories):

```php
GameResult::individualRanking(?array $players = null, bool $reverseScore = false, bool $reverseScoreAux = false)
GameResult::solo(Player|int|null $player = null, int $score = 0, bool $win = true)   // null = the only player
GameResult::coop(?array $players = null, int $score = 0, bool $win = true)           // null = all players
// Bga\GameFramework\GameResult\Player:
new Player(int $id, string $name, string $color = '000000', ?int $score = null, ?int $scoreAux = null)
Player::fromPlayerDb(array $playerDb): Player
Player::fromPlayersDb(array $playersDb): array   // Player[]
```

For `solo` and `coop` the score is display only; `$win` decides the outcome.

Other conventions:

- Store scores the way you want them displayed; do not negate scores to fake reverse ranking (legacy trick).
- Winners versus unranked losers: give all winners one higher score and all losers one lower score and set `losers_not_ranked` in gameinfos (not for co-op or 2-player games).
- Semi-coop "everybody loses": equal scores give a shared tie.
- Dynamic hidden score example: `setVisibility(fn() => $this->isScoreHidden() ? CounterVisibility::HIDDEN : CounterVisibility::VISIBLE)`.

## 18. Elimination, quitting, concede

- **Quitting / timeout** turns a player into a zombie (the state's `zombie()` plays for them) and normally *neutralises* the results. A "Keep ranking on player quit" setting can be requested from Studio Support for games that stay fair with a zombie.
- **Rule-based elimination**: `$this->eliminatePlayer($playerId)` (id), only when the rules eliminate the player. Ensure the player is no longer active at the end of that action. If this eliminates the last remaining player you must do your end scoring and transition to game end in the same action, otherwise the framework jumps straight to the final state.
- **Concede hook**: `onConcede($concederTeam)` on `Game`; the conceder's id is `$concederTeam->players[0]->id`. Bookkeeping only: do not change game state. Exceptions thrown here are logged, not propagated.

## 19. Statistics

Declared in `stats.jsonc` (`table` and `player` sections); values typed int, float or bool per declaration.

`$this->bga->tableStats`

| Method | Notes |
|---|---|
| `init(string\|array $nameOrNames, int\|float\|bool $value): void` | In `setupNewGame`. Several names can share a value. |
| `get(string $name): int\|float\|bool` | Typed per declaration. |
| `set(string $name, int\|float\|bool $value): void` | - |
| `inc(string $name, int\|float $delta): void` | Not for bool stats. |

`$this->bga->playerStats` (ids by default)

| Method | Notes |
|---|---|
| `init(string\|array $nameOrNames, int\|float\|bool $value, bool $updateTableStat = false): void` | For all players; call in `setupNewGame` after players exist. `true` also initialises same-named table stats. |
| `get(string $name, int $playerIdOrNo): int\|float\|bool` | - |
| `getAll(string $name): array` | Keyed by id or number. |
| `set(string $name, int\|float\|bool $value, int $playerIdOrNo): void` | - |
| `setAll(string $name, int\|float\|bool $value): void` | - |
| `inc(string $name, int\|float $delta, int $playerIdOrNo, bool $updateTableStat = false): void` | `true` also increments the same-named table stat. |
| `incAll(string $name, int\|float $delta): void` | - |
| `setUseNo(bool $useNo): void` | Player args and `getAll` keys become seat numbers. |

Gotchas:

- Argument order is **name, value, player**. Legacy `initStat('player', $name, $v)`, `setStat($v, $name, $playerId)`, `incStat($delta, $name, $playerId)`, `getStat($name, $playerId)` put the value first; do not mix them up when porting.
- Only `init` and `inc` have `updateTableStat`; `set`, `setAll`, `incAll` never touch the table stat.
- A stat never initialised or updated stays *undefined* and is excluded from averages; initialising to 0 records a real zero. Only initialise the stats relevant to the chosen variant.
- Compute derived/average stats in your end-score state.

## 20. Table options and user preferences

`$this->bga->tableOptions`

| Method | Notes |
|---|---|
| `get(int $optionId): ?int` | Option id from `gameoptions.jsonc` (range 100-199). `null` when the option does not exist for this table (table created before the option was added): always provide a fallback, `get(104) ?? 1`. |
| `set(int $optionId, int $value): void` | For resolving a "random" option to its concrete value so the displayed option matches. Id and value must both exist in the config or it throws. |
| `isTurnBased(): bool` / `isRealTime(): bool` | Play mode. |
| `getGameVersion(): int` | Game version this table runs. |
| `getGameLanguage(): ?int` | Index from gameinfos `language_dependency` (e.g. `{ "1": "en", "2": "fr" }`), `null` if the game has no game languages. It is a table setting, not the viewer's UI language. `language_dependency: true` requires a common language without a fixed list; `false`/absent = no restriction. |

`$this->bga->userPreferences`

| Method | Notes |
|---|---|
| `get(int $playerId, int $prefId): ?int` | Cached preference value (id from `gamepreferences.json`), `null` if unset. Takes a player **id**. Read-only on the server; changes go through the front-end preferences API. The cache is refreshed when a player changes a preference or opens a running turn-based table. |

```php
$expansion = $this->bga->tableOptions->get(100) === 1;
$autoPass  = ($this->bga->userPreferences->get($playerId, 101) ?? 0) === 1;
```

`setupNewGame($players, $options)` also receives `$options`, but the documented access path is `tableOptions->get()`.

## 21. Randomness

- `bga_rand($min, $max): int` (inclusive bounds; backed by `random_int`). Use it for every individual random choice. **Do not** use `rand`, `mt_rand` or SQL `RAND()`.
- Random array element: `$keys = array_keys($a); $key = $keys[bga_rand(0, count($keys) - 1)];` (handle the empty array yourself). For a sample without replacement, repeat and `unset` the picked key.
- Shuffling stored cards/pieces: use the Deck or ItemManager shuffle method, not your own.
- Tournament seeds (section 25) are returned to you but never applied automatically.

## 22. Undo: savepoints and log removal

Follow the BGA Undo policy when deciding what may be undone.

### Built-in DB savepoint

Enable `"db_undo_support": true` in `gameinfos.jsonc`. On a released game this only affects newly created tables; running tables may lack the savepoint tables.

| Method (on `Game`) | Notes |
|---|---|
| `undoSavepoint()` | Requests **one** snapshot. Only sets a flag: the snapshot is taken when the request's notifications are flushed, i.e. after any state transitions that follow. Think about which state will actually be saved. **Not supported in multiactive states**, including a GAME state that continues into a multiactive state before the save happens. |
| `undoRestorePoint()` | Restores the snapshot. The active player must be the one for whom it was saved. Afterwards either transition immediately (`return PlayerTurn::class;`) or call `gamestate->reloadState()` before reading cached state values. |

### Custom undo with `$this->bga->logs`

| Method | Notes |
|---|---|
| `getCurrentMoveId(): int` | Move id of the current action; store it with your undo data. |
| `remove(int $startMoveId): void` | Deletes logs of that move and all later ones, sends the `bgaRemoveLogs` notification, and stops persisting further notifications in this request. |

Recipe: when acting, save previous values + `getCurrentMoveId()` (e.g. in a global). When undoing: restore the DB yourself, notify the clients so the UI matches, delete the undo record, then call `remove($moveId)` **last**. No further gameplay notification or action after it; any transition should only return to the restored decision point. `remove` neither reverts data nor refreshes the UI by itself.

## 23. Exceptions

Throwing aborts the request: DB rolled back, queued notifications dropped.

| Class (`Bga\GameFramework\...`) | Use | What the player sees |
|---|---|---|
| `UserException` | Expected refusal: the move breaks a rule. | The (translated) message. Not logged as an error. |
| `SystemException` | Technical inconsistency, impossible input, cheating attempt. | Generic error; details logged, hidden from the player. |
| `VisibleSystemException` | Unexpected failure whose detail helps bug reports. | Message shown as an unexpected error, and logged. |

Confirmed against `_ide_helper.php`: the three classes are exactly `Bga\GameFramework\UserException`, `SystemException` and `VisibleSystemException`; each extends `\Exception` and has the single-parameter constructor `__construct(string|NotificationMessage $message)` (no code, no args parameter). The stub says only the `UserException` message should be translated. All accept a string or a `NotificationMessage` (for arguments):

```php
use Bga\GameFramework\{UserException, VisibleSystemException, NotificationMessage};

throw new UserException(clienttranslate('Choose a card before continuing'));
throw new UserException(new NotificationMessage(
    clienttranslate('Choose exactly ${count} cards'), ['count' => $required],
));
throw new VisibleSystemException("Unknown tile location: $location");   // untranslated
```

Legacy global classes `\BgaUserException`, `\BgaSystemException`, `\BgaVisibleSystemException`, and `\feException` still appear (even in one official state-class example and in the `legacy` storage-limit example which catches `\feException` with code `FEX_legacy_size_exceeded`). Prefer the namespaced classes in new code. All four legacy classes (and the `FEX_NOCODE` constant) are tagged `@deprecated` in `_ide_helper.php`: `BgaUserException` -> `UserException`, `BgaSystemException` -> `SystemException`, `BgaVisibleSystemException` -> `VisibleSystemException`. Their constructor is `($message, $code = 100, ?array $args = null)`.

## 24. Debugging

### Debug functions

Any `Game` method named `debug_*` shows up in the Studio debug toolbar (bug icon). Parameters are detected from the signature; functions with parameters open an input dialog (shown with `...`), others run at once. `#[Debug(reload: true)]` (`use Bga\GameFramework\Actions\Debug;`) reloads the client afterwards; `reload` (`bool`, default `false`) is the attribute's only parameter (confirmed against `_ide_helper.php`).

```php
use Bga\GameFramework\Actions\Debug;

#[Debug(reload: true)]
function debug_setCardType(int $id, int $type, int $typeArg = 0)
{
    $this->bga->db->execute('UPDATE card SET card_type = ?, card_type_arg = ? WHERE card_id = ?', [$type, $typeArg, $id]);
}

function debug_playToEndRound()
{
    $round = $this->getCurrentRound();   // game helper
    $this->bga->debug->playUntil(fn(int $count) => $this->getCurrentRound() > $round || $count >= 200);
}
```

### `$this->bga->debug`

`playUntil(callable $fn)`: calls `$fn(int $count)` before each iteration starting at 0; while it returns `false`, increments the count and runs the `zombie()` callback of every active player. One iteration may move several players and is not necessarily one turn. Requires working zombie methods. Always include a count cap so it terminates. Useful stop conditions: `$this->gamestate->getCurrentMainStateId() >= 99`, `$this->getGameProgression() >= 50`, `(int)$this->getActivePlayerId() === $playerId`.

### Environment

`Bga\GameFramework\Table::getBgaEnvironment()` returns `'studio'` or `'prod'`; use it to hide work in progress from production.

### Debug toolbar (Studio)

First row: links (no effect on the game). Second row: state navigation and value editing; some controls are hidden until enabled in the toolbar's Settings (`...`) menu.

| Control | Use |
|---|---|
| DB icon | Open the table's database. |
| Input / Output | Inspect actions and notifications with parameters. |
| Request & SQL / Unexpected exceptions | Logs. |
| Preloaded assets | Load status of images, sounds, fonts. |
| Reload / CSS | Reload the page / only the stylesheet. |
| Dummy translations | Wraps translatable text in guillemets; unmarked text is not going through a translation function. |
| Player names / Spectator | Open the table as that player or as a spectator in a new tab. |
| Save 1-3 / Load 1-3 / Load previous state | Snapshot and restore the table; "previous" is auto-saved before the last action. |
| Load bug report | Import the saved state of a bug report id (also stored in slot 1). |
| Play one move / Play N moves / Play until I am active / Play to end | Run zombie iterations. |
| State (Jump to state) | Jump straight to a state, e.g. `EndScore`. |
| Globals | View/add/edit/delete `bga->globals`. |
| Counters | View/edit registered counters. |
| State actions | List the current state's actions and submit one with parameters. |
| Bug icon | Run `debug_*` functions. |

## 25. Tournament data

`$this->bga->tournament`

| Method | Notes |
|---|---|
| `isTournament(): bool` | Is this table a tournament encounter. |
| `getInfo(): array` | `[]` outside tournaments. Possible fields: `id`, `name`, `championship_name`, `oot_options` (out-of-time policy such as `no_kick`, `auto_kick`), `tournament_group` (BGA group id), `tournament_parent_id`, `avatar`. |
| `getSeedInfo(): array` | `[]` outside tournaments. Possible fields: `tournament_seed` (all encounters), `step_seed` (one step), `parent_tournament_seed` (same parent). For deterministic shared setups; not applied to RNG automatically. |
| `storePlayerGameData(int $playerId, string $key, mixed $data): void` | JSON per player for the current tournament. |
| `retrievePlayerGameData(int $playerId, string $key): null\|string\|array` | `null` if absent. A key containing `%` returns a map of matching keys (or `[]`). |
| `removePlayerGameData(int $playerId, string $key): void` | `%` patterns allowed. Data is also purged when the tournament ends. |

Constraints: guard store/retrieve/remove with `isTournament()` (they fail otherwise). Keys: 1-16 ASCII letters/digits (`%` only in retrieve/remove patterns). Player ids positive. Total JSON per player and tournament must fit in 65,535 bytes. Data is scoped to the tournament id (stages with different ids do not share). Info and seeds are cached per request.

## 26. Cross-table persistence (`legacy`)

`$this->bga->legacy`: data surviving beyond one table (campaign/legacy games). Not for ordinary table data.

| Method | Notes |
|---|---|
| `get(string $key, int $playerId, mixed $defaultValue = null): mixed` | Player id `0` = data shared by all tables of the game. Objects come back as objects (`$progress->chapter`). |
| `set(string $key, int $playerId, mixed $value, int $ttl = 365): void` | JSON, max 64 KiB per key/player/game. `$ttl` in days, max 365. |
| `delete(string $key, int $playerId): void` | - |
| `getTeam(mixed $defaultValue = null): mixed` | Data for the current table's team + game; default if absent or null. |
| `setTeam(mixed $value, int $ttl = 365): void` | Single value, 64 KiB total per team/game. |
| `deleteTeam(): void` | - |

Rules: these call the main site, so read sparingly (once per player/team per game). **Write only during the game's last action**; `set`/`setTeam` are forbidden in setup. Exceeding the size limit throws `\feException` with code `FEX_legacy_size_exceeded`: catch it so the game can still end, and do not retry with the same payload.

## 27. Player colour preferences

Only when colours carry no rules meaning:

1. `"favorite_colors_support": true` in `gameinfos.jsonc` (advertises support).
2. In `setupNewGame`, after creating the player rows:

```php
$gameinfos = $this->getGameinfos();
if ($gameinfos['favorite_colors_support'] ?? false) {
    $this->reattributeColorsBasedOnPreferences($players, $gameinfos['player_colors']);
}
$this->reloadPlayersBasicInfos();
```

- `reattributeColorsBasedOnPreferences(array $players, array $allColors): void` assigns among your available colours.
- Optional `getSpecificColorPairings(): array` override maps a preference colour to one of your colours or a list of acceptable ones, e.g. `['ff0000' => ['990000', 'aa1122'], '0000ff' => '89cfff']`. Targets must be in `$allColors`; otherwise the default matching applies.
- Fixed preference keys: red `ff0000`, green `008000`, blue `0000ff`, yellow `ffa500`, black `000000`, white `ffffff`, pink `e94190`, purple `982fff`, cyan `72c3b1`, orange `f07f16`, khaki green `bdd002`, gray `7b7b7b`.
- Never tie a colour to a seat in your logic. Test via the preferred colour in your Studio account settings.

## 28. Moderation of free text

`logTextForModeration($playerId, $text)`: call whenever a player types free text that others can see (clue, answer). It lets players report it; it adds no visible log. Not needed for choices among predefined entries.

## 29. Extra classes and autoloading

PSR-4 under `modules/php`: `Bga\Games\YourGameName\ScoreManager` lives in `modules/php/ScoreManager.php`; `Bga\Games\YourGameName\Cards\StandardCard` in `modules/php/Cards/StandardCard.php`. No `require_once` needed. Folder and file names must match namespace and class name exactly. Only available with the namespaced `modules/php/Game.php` entry point.

## 30. Legacy-to-modern cheat sheet

| Legacy (old wiki / old games) | Modern |
|---|---|
| `<game>.game.php`, class extends `Table`, global namespace | `modules/php/Game.php`, `namespace Bga\Games\<Name>`, extends `Bga\GameFramework\Table` |
| `states.inc.php` `$machinestates` + `st*`/`arg*` methods in the game class | State classes with `onEnteringState` / `getArgs` |
| `<game>.action.php` with `getArg(..., AT_xxx)` | Typed `act*` parameters + `#[IntParam]` etc. |
| `$this->checkAction('x')` first line of each action | Automatic |
| `$this->gamestate->nextState('name')` | `return NextState::class;` |
| `$this->getCurrentPlayerId()` / `getActivePlayerId()` | Injected `$currentPlayerId` / `$activePlayerId` (or `...No`) |
| `notifyAllPlayers` / `notifyPlayer` | `bga->notify->all` / `bga->notify->player` |
| `DbQuery`, `getObjectListFromDB`, ... with concatenated SQL | `bga->db->execute/getObjectList/...` with bound parameters |
| `initGameStateLabels`, `get/set/incGameStateValue` | `bga->globals`, `bga->tableOptions->get()` |
| `initStat`, `setStat($v, $name, $pid)`, `incStat($d, $name, $pid)`, `getStat` | `bga->tableStats` / `bga->playerStats` (name first) |
| `UPDATE player SET player_score = ...` via `DbQuery` | `bga->playerScore->set/inc` |
| negative scores to reverse ranking | `GameResult::individualRanking(reverseScore: true)` |
| `new \BgaUserException(...)` | `new UserException(clienttranslate('...'))` |
| `material.inc.php` | PHP classes / `data/` + `bga->data` |
| `zombieTurn(...)` in the game class (not in the scoped pages; known from older games) | `zombie()` in each state class |
| `$this->gamestate->state()['name']`, `state_id()` | `getCurrentMainState()->name`, `getCurrentMainStateId()` |

## 31. Unclear / verify list

Settled (confirmed against `_ide_helper.php`, 2026-12-21; see [api-signatures.md](api-signatures.md)):

- **`$this->bga` / `$this->gamestate` inside state classes:** both are declared properties of the state base class, so `$this->bga->...` and `$this->gamestate->...` are valid directly on a state, as is `$this->game->bga->...`. Section 4 lists which services also have direct shortcuts and which exist only under `->bga`.
- **`ST_END_GAME`:** the framework declares **no** such constant. The generated skeleton defines it itself (`const ST_END_GAME = 99;` at the top of `modules/php/States/EndScore.php`). The stub only says the end state "should have id 99". `return 99;` is equivalent.
- **`setAll(...): int`** on the score counters: documented in the stub as "the new value".
- **`activeNextPlayer()` return value:** `int|string`, "the new active player id" (`activePrevPlayer(): int`).
- **`getGameinfos(): array`** is declared; the key list is in api-signatures.md (A7).
- **`eliminatePlayer(int $player_id): void`**: one parameter.
- **Exception classes:** the namespaced `UserException` / `SystemException` / `VisibleSystemException` are current; all `Bga*Exception` classes and `feException` are tagged deprecated.
- Logging helpers exist on `Table`: `debug(string $message)`, `trace(string $message)`, `warn(string $message)`, `error(string $message)`, `dump(string $prefix, mixed $object)`.
- **Legacy `zombieTurn(array $state, int $active_player): void`** appears (commented out) in the stub, confirming the legacy signature.
- **`getPlayerCount()`** is an alias of `getPlayersNumber()` and is not tagged deprecated.

Still open:

- **Player-row creation in `setupNewGame`** is not shown in the scoped docs; `bga->db` refuses the `player` table. Keep the skeleton code.
- **Not declared in the stub** (test before use): `getPlayerColorByNo`, `getPlayerNoAfter` / `getPlayerNoBefore`, `onConcede`, `bIndependantMultiactiveTable`, `doNotWriteNextNotificationsToDatabase`, `FEX_legacy_size_exceeded`.
- **Config file extensions** (`.json` vs `.jsonc`) differ between the wiki and the official docs (the stub's comments say `stats.json`, `gameoptions.json`, `gamepreferences.json`).
- **Translation of strings inside `data/` files** is not covered.
- **`JsonParam` default `alphanum`** allows hyphens while `StringParam(alphanum: true)` does not; this asymmetry is as documented (the stub confirms the defaults `alphanum: true` for `JsonParam`, `false` for `StringParam`, but not the character sets).

## Sources

- https://doc.studio.boardgamearena.com/framework-documentation/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/actions/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/notify/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/database/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/globals/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/data/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/players/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/player-score/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/player-score-aux/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/player-stats/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/table-stats/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/table-options/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/user-preferences/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/logs/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/debug/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/tournament/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/legacy/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/deck-factory/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/item-manager-factory/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/counter-factory/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-state-classes/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-database-model/
- Cross-checked (outside the assigned scope, for consistency only): the official Reversi and Hearts tutorials, "How projects and the framework work", Zombie Mode and PlayerCounter pages on doc.studio.boardgamearena.com
- Legacy wiki (may be outdated): https://en.doc.boardgamearena.com/Studio_file_reference
- Legacy wiki: https://en.doc.boardgamearena.com/Studio_function_reference
- Legacy wiki: https://en.doc.boardgamearena.com/Players_actions:_yourgamename.action.php
- Legacy wiki: https://en.doc.boardgamearena.com/Game_material_description:_material.inc.php
- Legacy wiki: https://en.doc.boardgamearena.com/Your_game_state_machine:_states.inc.php
