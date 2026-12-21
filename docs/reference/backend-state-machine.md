# BGA Studio back end: the game state machine

Reference for defining game states with **state classes** (`modules/php/States/*.php`), the current
official way, plus a short guide to the legacy `states.inc.php` so old code stays readable.
Companion file: [backend-game-logic.md](backend-game-logic.md) (Game class, notifications, DB, scores...).

Conventions: "official" = current docs on doc.studio.boardgamearena.com; "legacy" = old wiki style.
**Unclear / verify** notes flag gaps or contradictions in the docs. No API here is invented.

## Contents

1. [Concepts](#1-concepts)
2. [Anatomy of a state class](#2-anatomy-of-a-state-class)
3. [Constructor parameters](#3-constructor-parameters)
4. [State types](#4-state-types)
5. [First state and last state](#5-first-state-and-last-state)
6. [`getArgs()`](#6-getargs)
7. [`onEnteringState()`](#7-onenteringstate)
8. [Action methods `act*`](#8-action-methods-act)
9. [Moving to another state](#9-moving-to-another-state)
10. [`zombie()`](#10-zombie)
11. [Injected parameter summary](#11-injected-parameter-summary)
12. [Multiple-active-player states](#12-multiple-active-player-states)
13. [Private parallel states](#13-private-parallel-states)
14. [Single-active versus multiactive: behaviour differences](#14-single-active-versus-multiactive-behaviour-differences)
15. [Design guidance](#15-design-guidance)
16. [Worked example A: one complete state class](#16-worked-example-a-one-complete-state-class)
17. [Worked example B: a complete 4-state game](#17-worked-example-b-a-complete-4-state-game)
18. [Legacy `states.inc.php`](#18-legacy-statesincphp)
19. [Unclear / verify list](#19-unclear--verify-list)
20. [Sources](#sources)

---

## 1. Concepts

- The framework runs a finite state machine per table. It stores the current state in the DB, runs the state's entry logic, and only accepts the actions that state declares.
- Framework-owned states: **id 1** `gameSetup` and **id 99** `gameEnd`. Never reuse or modify them. Everything between is yours.
- One PHP class per state, in `modules/php/States/`, extending `Bga\GameFramework\States\GameState`. A state class bundles: constructor (declaration), `getArgs()` (data for the client), `onEnteringState()` (automatic logic), `act*()` methods (player actions), `zombie()` (bot move for a player who left).
- A new `Game` object and new state objects are built for each request; keep no data in properties between requests.
- Three working types: **active player** (one player acts), **multiple active player** (several act simultaneously), **game** (no one acts; automatic logic that always redirects). A fourth type, **private**, exists only inside a multiactive "master" state.
- Typical turn loop: `PlayerTurn` (ACTIVE_PLAYER) -> `NextPlayer` (GAME, picks the next player or ends) -> `PlayerTurn` ... -> `EndScore` (GAME) -> 99.

## 2. Anatomy of a state class

File `modules/php/States/PlayerTurn.php`:

```php
<?php
declare(strict_types=1);

namespace Bga\Games\MyGame\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\MyGame\Game;

class PlayerTurn extends GameState
{
    function __construct(protected Game $game)
    {
        parent::__construct($game,
            id: 2,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must play a card or pass'),
            descriptionMyTurn: clienttranslate('${you} must play a card or pass'),
        );
    }

    public function getArgs(): array { return []; }

    public function onEnteringState(int $activePlayerNo) { }

    #[PossibleAction]
    public function actPass(int $activePlayerNo) { return NextPlayer::class; }

    public function zombie(int $playerNo) { return NextPlayer::class; }
}
```

Rules:

- Must extend `Bga\GameFramework\States\GameState` and use exactly this constructor pattern (`protected Game $game` promoted property, then `parent::__construct($game, id: ..., type: ...)` with named arguments).
- Namespace `Bga\Games\<GameName>\States`; file name = class name (PSR-4). Classes in subfolders of `States/` need a namespace matching the subfolder.
- Reach the game through `$this->game`: `$this->game->getPlayerNameByNo(...)`, your own managers (`$this->game->cards`). For framework services, `$this->game->bga->notify` / `$this->game->gamestate` and the shorter `$this->bga->notify` / `$this->gamestate` are equivalent: the state base class declares its own `bga` and `gamestate` properties (confirmed against `_ide_helper.php`; details in section 19).
- All of `getArgs`, `onEnteringState`, `act*`, `zombie` are optional except: `zombie` is **mandatory for every non-GAME state**, and a GAME state is useless without an `onEnteringState` that redirects.
- Renaming or deleting a state file locally does not remove the old file on the Studio server; a leftover file yields `Invalid id for state class ... (already used by another state)`. Delete it on the server (SFTP).

## 3. Constructor parameters

Passed as named arguments to `parent::__construct($game, ...)`. Only `$game`, `id` and `type` are required.

Exact signature (confirmed against `_ide_helper.php`; these nine are the only parameters, so there is no `action`, `args` or `possibleActions` argument):

```php
public function __construct(
    \Bga\GameFramework\Table $game,
    public int $id,
    public \Bga\GameFramework\StateType $type,
    public ?string $name = null,
    public string $description = '',
    public string $descriptionMyTurn = '',
    public array $transitions = [],
    public bool $updateGameProgression = false,
    public int|string|null $initialPrivate = null,
)
```

| Parameter | Default | Meaning |
|---|---|---|
| `id` | required | Positive int, unique across all states. `1` and `99` are reserved. Any other value is allowed, including above 100. **Never change an id after release**: running tables (including turn-based ones) would break. |
| `type` | required | A `Bga\GameFramework\StateType` value, see section 4. |
| `name` | `null` in the signature; the docs say it then falls back to the class name, same capitalisation | Identifier used by game logic and by the front end (state handler name). Must be a valid identifier (no spaces/special characters). Sharing a name between states is possible but discouraged. |
| `description` | `''` | Status-bar text shown to everyone **except** the active player(s). Wrap in `clienttranslate`. Optional for GAME states (use `''`, or a real text if the client may sit in the state while synchronous notifications animate, e.g. "Computing end score..."). |
| `descriptionMyTurn` | `''` | Same, shown to the active player(s). **Mandatory for `ACTIVE_PLAYER` and `MULTIPLE_ACTIVE_PLAYER`.** |
| `updateGameProgression` | `false` | `true` => the framework calls `Game::getGameProgression()` when entering this state. **At least one state must set it.** Usually the next-player state. |
| `initialPrivate` | `null` | On a multiactive master state: the first private state players enter. Accepts `null`, an int state id, or a class name (`initialPrivate: PlaceCard::class`). |
| `transitions` | `[]` | A real constructor parameter (`public array $transitions = []`). Map `transitionName => stateId`, only needed for `gamestate->nextState('name')` and legacy-style named transitions, e.g. `transitions: ['nextReplacement' => 9]`. Not needed when callbacks return class names. |

Description placeholders:

| Placeholder | Meaning |
|---|---|
| `${actplayer}` | Active player's name (in `description`). |
| `${you}` | "You" (in `descriptionMyTurn`). |
| `${otherplayer}` | Another player's name in their colour. **You must return both `otherplayer` (name) and `otherplayer_id` (id) from `getArgs()`; otherwise the game does not load.** |
| `${anyKey}` | Any key returned by `getArgs()`. Translatable values: mark with `clienttranslate` and list the key in the `i18n` array returned by `getArgs()`. |
| `${_private.key}` | A private arg of the viewing player (legacy wiki; see section 6). |

Reading the current state in PHP: `$this->game->gamestate->getCurrentMainState()->name`.

Named constants for ids are recommended over magic numbers:

```php
namespace Bga\Games\MyGame;

class StateConstants {
    const PLAYER_TURN = 2;
    const NEXT_PLAYER = 3;
    const END_SCORE   = 98;
    const END_GAME    = 99;   // framework's final state
}
// in a state: id: StateConstants::PLAYER_TURN,
```

## 4. State types

`use Bga\GameFramework\StateType;`

| Enum value | Legacy string | Who can act | Notes |
|---|---|---|---|
| `StateType::ACTIVE_PLAYER` | `'activeplayer'` | Exactly one player | Active player must be set **before** entering; cannot change during the state. |
| `StateType::MULTIPLE_ACTIVE_PLAYER` | `'multipleactiveplayer'` | 0..N players | Active set is managed **inside** the state (start in `onEnteringState`). |
| `StateType::PRIVATE` | `'private'` | One player, privately | Only reachable inside a multiactive master state (section 13). |
| `StateType::GAME` | `'game'` | Nobody | Automatic step; `onEnteringState` must redirect to another state. |
| `StateType::MANAGER` | `'manager'` | - | Declared in the enum (confirmed against `_ide_helper.php`) but reserved: "should not be used, except for setup and end game states". Never use it for your own states. |

## 5. First state and last state

- **First state:** `Game::setupNewGame()` returns its class name (`return PlayerTurn::class;`). If nothing is returned, the first state is the one with id `2`.
- For a first state of type `ACTIVE_PLAYER`, an active player must already be set in `setupNewGame` (the skeleton calls `$this->activeNextPlayer();`).
- **Last state:** you cannot modify state 99. Put final scoring and end-of-game statistics in your own GAME state just before it (the skeleton provides `EndScore`), and end the game from there by returning `99` (default ranking) or a `GameResult` (reverse scoring, co-op, solo; see the game-logic doc, section 17).
- **Never override `stGameEnd()` or `argGameEnd()` in `Game.php`**: the table can get stuck on "Recording game results + computing statistics in progress...".

## 6. `getArgs()`

`public function getArgs(...): array` returns what the client needs to render this state: legal moves, counts, placeholder values for the descriptions. The client receives it as `args.args` in its state-entering callback.

Rules:

- **Must return an array** (associative). Returning a scalar causes hard-to-debug errors.
- Read-only: no DB writes, no notifications.
- It is evaluated before `onEnteringState` (which can receive the result as `array $args`), so it cannot see changes made by `onEnteringState`.
- Everything returned is **public to all players and spectators** (visible in the browser even if the UI hides it) unless placed under `_private`.
- Never use the current player here (`getCurrentPlayerId()` etc.): state data is broadcast to everyone regardless of who triggered the transition. In multiactive states do not use the active player either; send per-player data.

Injected parameters (by name): `int $activePlayerId` / `$active_player_id`, `int $activePlayerNo` / `$active_player_no` (ACTIVE_PLAYER states only); `int $playerId` (aliases `$player_id`, `$currentPlayerId`, `$current_player_id`) and `int $playerNo` (aliases `$player_no`, `$currentPlayerNo`, `$current_player_no`) for the player owning the private state (PRIVATE states only).

### Special keys

| Key | Effect |
|---|---|
| `_private` | Map `playerIdOrNo => array`: each entry is sent only to that player. Keys are player **ids** unless `$this->bga->notify->setUseNo(true)` was called in the `Game` constructor, in which case they are player **numbers**. Client reads `args.args._private.someKey` (the player's own entry, already unwrapped). |
| `_merge_private` | `true` => the recipient's private entry is merged into the top level (`args.args.someKey`). Global switch: `$this->bga->notify->alwaysMergePrivate();` in the `Game` constructor. |
| `_no_notify` | `true` => the client is not told about entering/leaving this state (no flicker of its description, less data sent). **`onEnteringState` must then redirect to another state.** Synchronous notifications sent meanwhile appear under the *previous* state's description, so do not use it for states that animate (e.g. end scoring). |
| `i18n` | List of arg keys whose values must be translated client-side (values defined with `clienttranslate`). |
| `otherplayer`, `otherplayer_id` | Required pair for `${otherplayer}` in a description. |

```php
public function getArgs(int $activePlayerNo): array
{
    $playable = $this->game->getPlayableCardIds($activePlayerNo);   // game helper
    return [
        'playableCardsIds' => $playable,                             // public
        '_private' => [
            $activePlayerNo => ['hand' => $this->game->getHand($activePlayerNo)],  // only that player
        ],
        '_no_notify' => count($playable) === 0,                      // skip silently when nothing to do
    ];
}

public function onEnteringState(int $activePlayerNo, array $args)
{
    if ($args['_no_notify']) {
        return $this->actPass($activePlayerNo);   // must redirect when the state is skipped
    }
}
```

Performance: private args are costly, especially in `MULTIPLE_ACTIVE_PLAYER` states. Use them only when needed.

Legacy: `_private => ['active' => [...]]` targeted the active player(s) and could not be combined with per-player keys. Legacy docs also allow `${_private.count}` inside descriptions.

Client note (legacy JS API): in `onUpdateActionButtons(stateName, args)` the second parameter is the args directly (not `args.args`), and belongs to whatever state is current at that moment, which in multiactive situations may not be the one you expect.

## 7. `onEnteringState()`

Runs on the server each time the game enters the state.

- GAME states: do the automatic rule work (check end conditions, deal cards, pick the next player, score) then **return the next state**.
- Player states: optional preparation; in a multiactive state, activate the players here. Returning nothing keeps the game in the state, waiting for an action.
- May send notifications and write to the DB.

Injected parameters: `array $args` (result of `getArgs()`), plus the same player parameters as `getArgs` (`$activePlayerId`/`$activePlayerNo` in ACTIVE_PLAYER states; `$playerId`/`$playerNo` and aliases in PRIVATE states).

Return value: see section 9.

```php
// GAME state "NextPlayer"
function onEnteringState()
{
    $nextPlayerId = (int) $this->game->activeNextPlayer();
    $this->game->giveExtraTime($nextPlayerId);                 // needs a player id
    $nextPlayerNo = (int) $this->game->getPlayerNoById($nextPlayerId);
    $this->game->bga->playerStats->inc('turns_number', 1, $nextPlayerNo, updateTableStat: true);
    return $this->game->isGameOver() ? EndScore::class : PlayerTurn::class;   // isGameOver: game helper
}
```

(The stat call assumes `playerStats->setUseNo(true)` and a `turns_number` stat declared for both players and table.)

## 8. Action methods `act*`

- Name starts with `act`; carries `#[PossibleAction]` (`Bga\GameFramework\States\PossibleAction`). The attribute is what authorises the action in this state.
- Called from the client by name: `this.bga.actions.performAction('actPlayCard', { cardId: 12 })`. Request fields map to PHP parameters **by name**, converted according to the declared type (`int`, `float`, `bool`, `string`); arrays and JSON need `#[IntArrayParam]` / `#[JsonParam]`; `#[IntParam(min:, max:)]`, `#[StringParam(enum: [...])]` etc. add validation (full table in the game-logic doc, section 10).
- Before your code runs the framework verifies the action is possible in the current state and that the requester is active (disable only with `#[CheckAction(false)]` for deliberate out-of-turn actions, then call `gamestate->checkPossibleAction()` and validate the player yourself).
- If the current state has no matching action, the framework looks for an `act*` method on `Game` (actions available in any state).
- Injected: `array $args`, `int $activePlayerId`/`$activePlayerNo` (ACTIVE_PLAYER only; may differ from the requester), `int $currentPlayerId`/`$currentPlayerNo` (the requester), with snake_case aliases. A plain `$playerId` is not injected for actions.
- In multiactive and private states use the `current*` parameters; `active*` is meaningless there.
- An action returns no data to the client. It throws, or it changes state / sends notifications. Return value = next state (section 9) or nothing to stay.
- Order of work inside an action: validate (throw `SystemException` for impossible input, `UserException(clienttranslate(...))` for rule violations) -> update DB -> notify -> return next state.

```php
#[PossibleAction]
public function actPlayCard(int $cardId, int $activePlayerNo, array $args)
{
    if (!in_array($cardId, $args['playableCardsIds'])) {
        throw new UserException(clienttranslate('You cannot play this card now'));
    }
    $this->game->cards->moveCard($cardId, 'table', $activePlayerNo);
    $this->game->bga->notify->all('cardPlayed', clienttranslate('${player_name} plays a card'), [
        'player_id'   => $this->game->getPlayerIdByNo($activePlayerNo),
        'player_name' => $this->game->getPlayerNameByNo($activePlayerNo),
        'playerNo'    => $activePlayerNo,
        'cardId'      => $cardId,
    ]);
    return NextPlayer::class;
}
```

## 9. Moving to another state

### Return a destination (preferred)

`onEnteringState`, `act*` and `zombie` can return:

| Returned value | Effect |
|---|---|
| nothing / `null` | Stay in the current state. |
| `SomeState::class` | Go to that state class. |
| an `int` | Go to the state with that id. Must be a real int; numeric strings are rejected. `return 99;` ends the game. |
| a `Bga\GameFramework\GameResult\GameResult` | From the final scoring state: end the game with an explicit ranking (`GameResult::individualRanking(reverseScore: true)`, `::coop(...)`, `::solo(...)`). |

The redirect is processed **after the callback returns**. Consequences:

- A helper that computes the destination must have its result returned all the way up: `return $this->finishTurn();`. Calling a helper that "returns a state" without returning it does nothing.
- Chaining is done by returning another callback's result: `return $this->actPass($activePlayerNo);`.
- A state can return its own class to re-enter itself (the tutorial's `NextPlayer` does this to skip a player who cannot move).

### Imperative calls on `gamestate`

Use `$this->game->gamestate` from a state class.

| Call | Use |
|---|---|
| `nextState($transition = '')` | Follow a **named transition** from the current state's `transitions` map. Does not accept ids or class names. With `''`, the state must declare exactly one transition. Mostly legacy. |
| `jumpToState(int\|string $next_state): void` | Jump to an id or class, bypassing transitions; exceptional dispatch/recovery only. One parameter only (confirmed against `_ide_helper.php`). |
| `setPlayerNonMultiactive($playerId, $nextState)`, `setPlayersMultiactive($players, $nextState, ...)`, `setAllPlayersNonMultiactive($nextState)` | Multiactive bookkeeping; transition automatically to `$nextState` when nobody is left active. `$nextState` may be a transition name, state id, class name, or a callable returning one. |
| `nextPrivateState(...)` and friends | Private-state moves (section 13). |

Changing the active player (`activeNextPlayer()`, `activePrevPlayer()`, `gamestate->changeActivePlayer($playerId)`) must happen in a GAME state (or an action) and be followed by a transition in the same request, otherwise clients are not informed.

## 10. `zombie()`

Called by the framework when a player who has left the game (quit or expelled on time-out) must act: once when they leave, and every time they need to act afterwards. Also what the Studio debug "play" buttons and `bga->debug->playUntil()` execute for each active player.

- **Mandatory in every non-GAME state** (ACTIVE_PLAYER, MULTIPLE_ACTIVE_PLAYER, PRIVATE).
- First parameter identifies the zombie: `int $playerId` receives the player id; naming it `int $playerNo` (or `$player_no`) receives the seat number instead. `array $args` (state args) can also be injected.
- Return value works like any callback (section 9). The usual pattern is to return the result of one of the state's own action methods, passing the zombie as the acting player.
- There is **no current player** in a zombie call: never use `getCurrentPlayerId()` / `getCurrentPlayerName()` (directly or in helpers the zombie path calls). This is one more reason actions should take the injected player as a parameter.
- Outside `zombie()`, treat zombie players as normal players; `isCurrentPlayerZombie()` is deprecated.
- Do not try to end the game early because of a zombie, even with two players.

Zombie quality levels (declare the level you implemented in the Game Metadata Manager; if mixed, the most common level, lowest on ties):

| Level | Behaviour |
|---|---|
| 0 passing | Skip, doing only what keeps the game consistent (e.g. discard a random card). Enough for solo-only games. |
| 1 random | Random legal move. **Target level 1 or 2.** |
| 2 greedy | Best immediate gain from visible information; no planning, no memory, no blocking. |
| 3 smart | Plans ahead and/or remembers revealed information. |

```php
// level 0
function zombie(int $playerNo) { return NextPlayer::class; }

// level 1
function zombie(int $playerNo, array $args)
{
    $choice = $this->getRandomZombieChoice($args['playableCardsIds']);
    return $this->actPlayCard((int) $choice, $playerNo, $args);
}

// level 2: $points maps each possible choice to its immediate score
function zombie(int $playerNo, array $args)
{
    $points = [];
    foreach ($args['possibleSpaces'] as $space) {
        $points[$space] = $this->game->scoreForSpace($playerNo, $space);   // game helper
    }
    return $this->actPlace($this->getBestZombieChoice($points), $playerNo, $args);
}
```

Both helpers are public methods of the state base class, so they are called as `$this->...` inside a state (signatures confirmed against `_ide_helper.php`):

| Helper | Behaviour |
|---|---|
| `getRandomZombieChoice(array $choices): mixed` | Level 1. Returns one random entry of `$choices` (the Reversi tutorial passes a list of `['x'=>..,'y'=>..]` arrays and gets one back). |
| `getBestZombieChoice(array $choices, bool $reversed = false): mixed` | Level 2. `$choices` is an associative array `choiceKey => points`; returns the **key** with the most points, picking **randomly among tied top choices**. `$reversed = true` makes the fewest points the best. Because the result is an array key, it comes back as an `int` or `string`. |

Testing: the debug toolbar's play buttons run zombie moves; to test real quitting, create a table in **Friendly mode** (no karma penalty), open it as another player and choose "Quit this game".

## 11. Injected parameter summary

All are matched by parameter **name** (camelCase or snake_case) and typed `int` unless noted.

| Parameter | `getArgs` | `onEnteringState` | `act*` | `zombie` |
|---|---|---|---|---|
| `array $args` | - | yes | yes | yes |
| `$activePlayerId`, `$activePlayerNo` | ACTIVE_PLAYER only | ACTIVE_PLAYER only | ACTIVE_PLAYER only | - |
| `$currentPlayerId`, `$currentPlayerNo` | PRIVATE only (= the private state's player) | PRIVATE only | yes (= request author) | - |
| `$playerId`, `$playerNo` | PRIVATE only (the private state's player) | PRIVATE only | not injected | first parameter: the zombie player (id or number depending on the name) |
| client-sent fields | - | - | yes, by name | - |

## 12. Multiple-active-player states

Pattern:

1. Declare `type: StateType::MULTIPLE_ACTIVE_PLAYER` with both descriptions (`description` is what inactive/finished players see, e.g. "Waiting for other players").
2. In `onEnteringState`, activate players: `setAllPlayersMultiactive()`, or `setPlayersMultiactive($ids, $nextState, true)` for a subset (do not activate all then deactivate some). Return nothing.
3. Each action identifies its author with `int $currentPlayerId` / `$currentPlayerNo`, stores that player's choice, then calls `setPlayerNonMultiactive($currentPlayerId, NextState::class)`. When the last active player is deactivated the framework moves to `NextState`; the method returns `true` in that case.
4. Keep simultaneous choices hidden until everyone is done: store them, reveal in the following GAME state.
5. `zombie()` should make a default choice for that player and deactivate them the same way.

```php
public function onEnteringState()
{
    $this->game->gamestate->setAllPlayersMultiactive();
}

#[PossibleAction]
public function actGiveCards(#[IntArrayParam(min: 3, max: 3)] array $ids, int $currentPlayerId, int $currentPlayerNo)
{
    $this->game->storeGivenCards($currentPlayerNo, $ids);          // game helper, validates ownership
    $this->game->gamestate->setPlayerNonMultiactive($currentPlayerId, ResolveGifts::class);
}
```

Useful queries: `gamestate->getActivePlayerList()`, `gamestate->isPlayerActive($playerId)`, `gamestate->isMultiactiveState()`.

Letting a finished player change their mind: an action with `#[CheckAction(false)]` that calls `gamestate->checkPossibleAction('actChangeMind')`, verifies the requester is a legitimate non-eliminated player, then `setPlayersMultiactive([$currentPlayerId], NextState::class)`; the client must call it with `{ checkAction: false, checkPossibleActions: true }`. Use sparingly.

Not supported in multiactive states: the built-in undo savepoint (`undoSavepoint`).

## 13. Private parallel states

Purpose: in a multiactive phase where each player performs a *sequence* of steps, let every player progress through their own sub-states independently, with server-side args, validation and reload safety (which client-only states lack), and without forcing everybody to advance together.

Structure:

- One **master** state: `type: StateType::MULTIPLE_ACTIVE_PLAYER`, `initialPrivate: FirstStep::class` (or an id). Its `description` is what waiting players see; its `descriptionMyTurn` is never displayed (each private state has its own). Actions declared on the master are those available to players who are **not** in a private state (typically inactive players, e.g. `actChangeMind`).
- Several **private** states: `type: StateType::PRIVATE`, only `descriptionMyTurn` needed. Their `getArgs` / `onEnteringState` receive the owning player through `$playerId` / `$playerNo` (and aliases). Only actions declared on the player's current private state are accepted from that player; master-state actions are not.
- Private transitions must lead to another private state.

```php
// Master state
class PlanPhase extends GameState
{
    function __construct(protected Game $game)
    {
        parent::__construct($game,
            id: 10,
            type: StateType::MULTIPLE_ACTIVE_PLAYER,
            description: clienttranslate('Waiting for other players to finish planning'),
            descriptionMyTurn: '',
            initialPrivate: ChooseFirst::class,
        );
    }

    function onEnteringState()
    {
        $this->game->gamestate->setAllPlayersMultiactive();                    // 1. activate
        $this->game->gamestate->initializePrivateStateForAllActivePlayers();   // 2. enter initialPrivate
    }

    function zombie(int $playerId)
    {
        $this->game->gamestate->setPlayerNonMultiactive($playerId, ResolvePlans::class);
    }
}

// A private step
class ChooseFirst extends GameState
{
    function __construct(protected Game $game)
    {
        parent::__construct($game,
            id: 50,
            type: StateType::PRIVATE,
            descriptionMyTurn: clienttranslate('${you} must make your first choice'),
        );
    }

    public function getArgs(int $playerId): array
    {
        return ['options' => $this->game->getFirstOptions($playerId)];   // game helper
    }

    #[PossibleAction]
    public function actChooseFirst(int $option, int $currentPlayerId)
    {
        $this->game->saveFirstChoice($currentPlayerId, $option);          // game helper
        $this->game->gamestate->nextPrivateState($currentPlayerId, ChooseSecond::class);
    }

    function zombie(int $playerId)
    {
        $this->game->gamestate->setPlayerNonMultiactive($playerId, ResolvePlans::class);
    }
}
```

The last private step finishes the player with `setPlayerNonMultiactive($currentPlayerId, ResolvePlans::class)`; a "back" action uses `nextPrivateState($currentPlayerId, ChooseFirst::class)`.

`gamestate` API (player arguments are ids):

| Call | Effect |
|---|---|
| `initializePrivateStateForAllActivePlayers()` | Put every active player into the master's `initialPrivate` state. |
| `initializePrivateStateForPlayers($playerIds)` / `initializePrivateState($playerId)` | Same for some / one. |
| `nextPrivateStateForAllActivePlayers($transition)` | Move all active players along a private transition. |
| `nextPrivateStateForPlayers($playerIds, $transition)` / `nextPrivateState($playerId, $transition)` | Same for some / one. |
| `setPrivateState($playerId, $newStateId)` | Direct dispatch bypassing transitions; exceptional. |
| `unsetPrivateStateForAllPlayers()` / `unsetPrivateStateForPlayers($playerIds)` / `unsetPrivateState($playerId)` | Clear; the player is then governed by the master state. Clear private states that are no longer needed. |
| `getPrivateState($playerId)` | Deprecated (returns an array); use `getCurrentState($playerId)`, `getCurrentStateId($playerId)`, `getCurrentStateClass($playerId)`. |

Parameter types (confirmed against `_ide_helper.php`): the `$transition` of `nextPrivateState`, `nextPrivateStateForPlayers` and `nextPrivateStateForAllActivePlayers` is `int|string`, documented as "the transition name, or state id, or class name". `setPrivateState(int $playerId, int|string $newStateId)` takes an id or a class name.

Notes:

- Activate players before initialising their private states. Initialisation and private transitions can execute the target state's callbacks.
- Inactive players are shown the master state, so the client must handle its waiting message and any action that reactivates a player.
- `getCurrentMainState*()` always describes the master state; use the per-player accessors for private states.

Alternative: **client states** (purely front-end sub-steps) can give a similar feel with no server state change, but progress is lost on F5, validation and args logic get duplicated client-side, and during a multiactive server state other players' activity changes re-trigger `onUpdateActionButtons`, so the client must preserve its client state.

## 14. Single-active versus multiactive: behaviour differences

| | `ACTIVE_PLAYER` | `MULTIPLE_ACTIVE_PLAYER` |
|---|---|---|
| When to set who is active | **Before** entering (previous GAME state or setup) | **Inside** the state, in `onEnteringState` |
| Changing active players during the state | Forbidden | Expected; activate/deactivate at any time |
| Client `onEnteringState` | Active player already flagged active; reliable | Players **not yet** flagged active; do activity-dependent UI in `onUpdateActionButtons` (modern front end: `onPlayerActivationChange`) |
| Client callback order (legacy JS API) | `onUpdateActionButtons` before `onEnteringState` during play, after it on reload | - |
| Who acts in an action | `$activePlayerId` / `$activePlayerNo` | `$currentPlayerId` / `$currentPlayerNo` only |
| Ending the state | return next state | `setPlayerNonMultiactive(..., $nextState)` |

## 15. Design guidance

- Mirror the rulebook's round/turn overview. A turn in which a player may do several things is normally **one** player state plus a GAME state to switch player, not one state per sub-action.
- Simple alternating game: two states (`PlayerTurn` <-> `NextPlayer`) plus `EndScore`.
- Phase-based euro game: one multiactive state for a simultaneous phase; an (ACTIVE_PLAYER, GAME) pair per sequential phase; a GAME state for round upkeep. A pair can be entered at either state depending on where phase initialisation fits.
- Always keep an end-score GAME state before 99 for final scores and derived statistics. It is also the jump target for testing ("Jump to state" in the debug toolbar).
- Put `updateGameProgression: true` on the state entered once per turn.
- Call `giveExtraTime($playerId)` when handing the turn to a player.
- States that are auto-skipped should use `_no_notify` to avoid flashing descriptions.

## 16. Worked example A: one complete state class

An active-player state in which the player places one of their tokens on a free cell or passes. `$this->game->board` is a game-defined manager.

```php
<?php
declare(strict_types=1);

namespace Bga\Games\MyGame\States;

use Bga\GameFramework\Actions\Types\IntParam;
use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\MyGame\Game;

class PlaceToken extends GameState
{
    function __construct(protected Game $game)
    {
        parent::__construct($game,
            id: 20,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must place a token (${remaining} left)'),
            descriptionMyTurn: clienttranslate('${you} must place a token (${remaining} left)'),
        );
    }

    /** Data for the client and for the ${remaining} placeholder. */
    public function getArgs(int $activePlayerNo): array
    {
        $free = $this->game->board->getFreeCells();            // list of ['x' => int, 'y' => int]
        return [
            'freeCells'  => $free,
            'remaining'  => $this->game->board->countTokensInReserve($activePlayerNo),
            '_no_notify' => count($free) === 0,
        ];
    }

    /** Nothing to place on: skip the turn without showing the state. */
    public function onEnteringState(int $activePlayerNo, array $args)
    {
        if ($args['_no_notify']) {
            return $this->actPass($activePlayerNo);
        }
    }

    #[PossibleAction]
    public function actPlace(
        #[IntParam(min: 0, max: 7)] int $x,
        #[IntParam(min: 0, max: 7)] int $y,
        int $activePlayerNo,
        array $args,
    ) {
        if (!in_array(['x' => $x, 'y' => $y], $args['freeCells'])) {
            throw new UserException(clienttranslate('This cell is not free'));
        }

        $this->game->board->placeToken($activePlayerNo, $x, $y);

        $this->game->bga->notify->all('tokenPlaced', clienttranslate('${player_name} places a token'), [
            'player_id'   => $this->game->getPlayerIdByNo($activePlayerNo),
            'player_name' => $this->game->getPlayerNameByNo($activePlayerNo),
            'playerNo'    => $activePlayerNo,
            'x' => $x,
            'y' => $y,
        ]);
        $this->game->bga->playerScore->inc($activePlayerNo, 1);   // notifies the score counter itself

        return NextPlayer::class;
    }

    #[PossibleAction]
    public function actPass(int $activePlayerNo)
    {
        $this->game->bga->notify->all('pass', clienttranslate('${player_name} passes'), [
            'player_id'   => $this->game->getPlayerIdByNo($activePlayerNo),
            'player_name' => $this->game->getPlayerNameByNo($activePlayerNo),
        ]);
        return NextPlayer::class;
    }

    /** Level 1 zombie: random legal placement, or pass. */
    public function zombie(int $playerNo, array $args)
    {
        if (count($args['freeCells']) === 0) {
            return $this->actPass($playerNo);
        }
        $cell = $this->getRandomZombieChoice($args['freeCells']);
        return $this->actPlace($cell['x'], $cell['y'], $playerNo, $args);
    }
}
```

Assumes `notify`, `playerScore` are in player-number mode (`setUseNo(true)` in the `Game` constructor). Client call: `this.bga.actions.performAction('actPlace', { x: 3, y: 4 })`.

## 17. Worked example B: a complete 4-state game

"Sticks": every player secretly adds 1 to 3 sticks to a pile of 10 (simultaneous phase); then players alternately take 1 to 3 sticks; whoever takes the last stick wins. Only documented APIs are used; data is kept in `bga->globals`, so no `dbmodel.sql` is needed.

```
setup(1) -> ChooseBid(10, multiactive) -> NextPlayer(3, game) -> PlayerTurn(2, active)
                                              ^                        |
                                              +---- pile > 0 ----------+
                                                   pile = 0 -> EndScore(98, game) -> 99
```

### `modules/php/Game.php` (relevant parts)

```php
<?php
declare(strict_types=1);

namespace Bga\Games\Sticks;

use Bga\GameFramework\Table;
use Bga\Games\Sticks\States\ChooseBid;

class Game extends Table
{
    public function __construct()
    {
        parent::__construct();
        $this->bga->notify->setUseNo(true);
        $this->bga->playerScore->setUseNo(true);
        $this->bga->playerStats->setUseNo(true);
    }

    protected function setupNewGame($players, $options = [])
    {
        // ... generated player-creation block, then:
        $this->reloadPlayersBasicInfos();

        $this->bga->playerStats->init('turns', 0);     // 'turns' declared in stats.jsonc (player section)
        $this->activeNextPlayer();                      // a stored active player to advance from later
        return ChooseBid::class;                        // first state
    }

    protected function getAllDatas(?int $currentPlayerNo): array
    {
        $result = [];
        // ... generated 'players' block (must include each player's score) ...
        $result['pile']  = $this->bga->globals->get('pile');           // null while bidding
        $result['myBid'] = $currentPlayerNo === null
            ? null
            : $this->bga->globals->get("bid_$currentPlayerNo");        // private: own bid only
        return $result;
    }

    public function getGameProgression()
    {
        if (!$this->bga->globals->has('pile')) {
            return 0;
        }
        $start = $this->bga->globals->get('pileStart');
        return (int) round(($start - $this->bga->globals->get('pile')) / $start * 100);
    }

    /** All seat numbers at the table. */
    public function getPlayerNos(): array
    {
        return array_values(array_map(fn($p) => (int) $p['player_no'], $this->loadPlayersBasicInfos()));
    }
}
```

### `modules/php/States/ChooseBid.php` (multiple active players)

```php
<?php
declare(strict_types=1);

namespace Bga\Games\Sticks\States;

use Bga\GameFramework\Actions\Types\IntParam;
use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\Sticks\Game;

class ChooseBid extends GameState
{
    function __construct(protected Game $game)
    {
        parent::__construct($game,
            id: 10,
            type: StateType::MULTIPLE_ACTIVE_PLAYER,
            description: clienttranslate('Other players must choose how many sticks to add'),
            descriptionMyTurn: clienttranslate('${you} must choose how many sticks to add (1 to 3)'),
        );
    }

    public function onEnteringState()
    {
        $this->game->gamestate->setAllPlayersMultiactive();
    }

    #[PossibleAction]
    public function actBid(#[IntParam(min: 1, max: 3)] int $bid, int $currentPlayerId, int $currentPlayerNo)
    {
        // One global per player: simultaneous players never rewrite each other's value.
        $this->game->bga->globals->set("bid_$currentPlayerNo", $bid);

        // Public notification without the secret value (also gives the move an id).
        $this->game->bga->notify->all('bidChosen', clienttranslate('${player_name} has chosen'), [
            'player_id'   => $currentPlayerId,
            'player_name' => $this->game->getPlayerNameByNo($currentPlayerNo),
            'playerNo'    => $currentPlayerNo,
            '_private'    => [$currentPlayerNo => ['bid' => $bid]],
        ]);

        // Leaves the state for NextPlayer once nobody is active any more.
        $this->game->gamestate->setPlayerNonMultiactive($currentPlayerId, NextPlayer::class);
    }

    public function zombie(int $playerId)
    {
        $playerNo = (int) $this->game->getPlayerNoById($playerId);
        $this->actBid(bga_rand(1, 3), $playerId, $playerNo);
    }
}
```

### `modules/php/States/NextPlayer.php` (game)

```php
<?php
declare(strict_types=1);

namespace Bga\Games\Sticks\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\Sticks\Game;

class NextPlayer extends GameState
{
    function __construct(protected Game $game)
    {
        parent::__construct($game,
            id: 3,
            type: StateType::GAME,
            updateGameProgression: true,
        );
    }

    public function onEnteringState()
    {
        $globals = $this->game->bga->globals;

        if (!$globals->has('pile')) {                 // first visit: reveal the bids
            $pile = 10;
            $bids = [];
            foreach ($this->game->getPlayerNos() as $no) {
                $bids[$no] = (int) $globals->get("bid_$no", 1);
                $pile += $bids[$no];
                $globals->delete("bid_$no");
            }
            $globals->set('pile', $pile);
            $globals->set('pileStart', $pile);
            $this->game->bga->notify->all('bidsRevealed', clienttranslate('The pile starts with ${pile} sticks'), [
                'pile' => $pile,
                'bids' => $bids,
            ]);
        }

        if ($globals->get('pile') <= 0) {
            return EndScore::class;
        }

        $nextPlayerId = (int) $this->game->activeNextPlayer();
        $this->game->giveExtraTime($nextPlayerId);
        return PlayerTurn::class;
    }
}
```

### `modules/php/States/PlayerTurn.php` (active player)

```php
<?php
declare(strict_types=1);

namespace Bga\Games\Sticks\States;

use Bga\GameFramework\Actions\Types\IntParam;
use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\Sticks\Game;

class PlayerTurn extends GameState
{
    function __construct(protected Game $game)
    {
        parent::__construct($game,
            id: 2,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must take 1 to ${maxTake} sticks'),
            descriptionMyTurn: clienttranslate('${you} must take 1 to ${maxTake} sticks'),
        );
    }

    public function getArgs(): array
    {
        $pile = (int) $this->game->bga->globals->get('pile', 0);
        return ['pile' => $pile, 'maxTake' => min(3, $pile)];
    }

    #[PossibleAction]
    public function actTake(#[IntParam(min: 1, max: 3)] int $count, int $activePlayerNo, array $args)
    {
        if ($count > $args['maxTake']) {
            throw new UserException(clienttranslate('There are not enough sticks left'));
        }

        $pile = $this->game->bga->globals->inc('pile', -$count);
        $this->game->bga->playerStats->inc('turns', 1, $activePlayerNo);

        $this->game->bga->notify->all('sticksTaken', clienttranslate('${player_name} takes ${count} stick(s)'), [
            'player_id'   => $this->game->getPlayerIdByNo($activePlayerNo),
            'player_name' => $this->game->getPlayerNameByNo($activePlayerNo),
            'playerNo'    => $activePlayerNo,
            'count'       => $count,
            'pile'        => $pile,
        ]);

        if ($pile === 0) {
            $this->game->bga->playerScore->set($activePlayerNo, 1);   // last stick wins
            return EndScore::class;
        }
        return NextPlayer::class;
    }

    public function zombie(int $playerNo, array $args)
    {
        return $this->actTake(bga_rand(1, $args['maxTake']), $playerNo, $args);
    }
}
```

### `modules/php/States/EndScore.php` (game, before the framework's end state)

```php
<?php
declare(strict_types=1);

namespace Bga\Games\Sticks\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\Sticks\Game;

class EndScore extends GameState
{
    function __construct(protected Game $game)
    {
        parent::__construct($game,
            id: 98,
            type: StateType::GAME,
            description: clienttranslate('Computing final scores...'),
        );
    }

    public function onEnteringState()
    {
        // Final statistics / tie-breakers would be computed here.
        return 99;   // framework end state; or: return GameResult::individualRanking(reverseScore: true);
    }
}
```

Points illustrated: first state returned from `setupNewGame`; multiactive entry + per-player deactivation with automatic transition; secret data via `_private`; GAME state doing reveal, end check and player rotation; `updateGameProgression`; typed/validated action parameters; args feeding both the description and validation; zombie delegating to the real action; ending through an end-score state.

## 18. Legacy `states.inc.php`

Deprecated: with state classes you should not need to edit this file. You will still meet it in older games. It defines a global `$machinestates` array keyed by state id. Two notations exist.

Builder notation:

```php
use Bga\GameFramework\GameStateBuilder;
use Bga\GameFramework\StateType;

$machinestates = [
    // 1 => GameStateBuilder::gameSetup(2)->build(),   // only if the first state is not 2
    2 => GameStateBuilder::create()
        ->name('playerTurn')
        ->description(clienttranslate('${actplayer} must play a card or pass'))
        ->descriptionMyTurn(clienttranslate('${you} must play a card or pass'))
        ->type(StateType::ACTIVE_PLAYER)
        ->args('argPlayerTurn')
        ->possibleActions(['actPlayCard', 'actPass'])
        ->transitions(['playCard' => 3, 'pass' => 3])
        ->build(),
    98 => GameStateBuilder::endScore()->build(),        // calls stEndScore() in the game class
];
```

Builder methods as declared in `_ide_helper.php`: static `create()`, `gameSetup(int|string $nextStateId = 2)`, `endScore()`, `gameEnd()`; then `name(string)`, `type(StateType)`, `description(string)`, `descriptionMyTurn(string)`, `action(string)`, `args(string)`, `possibleActions(array)`, `transitions(array)`, `updateGameProgression(bool)`, `initialPrivate(int)`, `build()`. (PHP method names are case-insensitive, so older files spelling them `descriptionmyturn` / `possibleactions` still run.)

Array notation (oldest): `2 => ["name" => "playerTurn", "type" => "activeplayer", "description" => ..., "descriptionmyturn" => ..., "args" => "argPlayerTurn", "action" => "stX", "possibleactions" => [...], "transitions" => ["next" => 3], "updateGameProgression" => true]`.

| Legacy field | Requirement (legacy) | Modern equivalent |
|---|---|---|
| array key (id) | same rules: positive, unique, not 1 or 99 | `id:` |
| `name` | mandatory | defaults to the class name |
| `type` | mandatory; strings `activeplayer`, `multipleactiveplayer`, `private`, `game` | `type: StateType::...` |
| `description` | mandatory (may be `''`) | `description:` |
| `descriptionmyturn` | mandatory for player states | `descriptionMyTurn:` (camelCase) |
| `action` => `'stSomething'` | mandatory for game states; names a method of the game class, by convention prefixed `st` | `onEnteringState()` in the state class |
| `args` => `'argSomething'` | optional; names a method of the game class, prefixed `arg`; must exist if declared and must return an array | `getArgs()` |
| `possibleactions` => `['actX', ...]` | mandatory for player states | `#[PossibleAction]` on each `act*` method |
| `transitions` => `['name' => id]` | mandatory; `''` allowed as the name when there is only one | return the target class / id |
| `updateGameProgression` | optional | `updateGameProgression:` |
| `initialprivate` | optional | `initialPrivate:` |

How legacy code flows:

- All `st*`, `arg*` and `act*` methods live in the single game class (`<game>.game.php`); there are no injected parameters, so code calls `$this->getActivePlayerId()` / `$this->getCurrentPlayerId()`.
- Actions start with `$this->checkAction('actX');` and end with `$this->gamestate->nextState('transitionName');` where the argument is the **transition name, not the target state's name**. Several transitions may lead to the same state. `nextState()` with no argument is valid only with a single transition.
- Game states: `function stNextPlayer() { $next = $this->getPlayerAfter($this->getActivePlayerId()); $this->gamestate->changeActivePlayer($next); $this->gamestate->nextState('next'); }`.
- Multiactive: `'action' => 'stMakeEveryoneActive'` (built-in, calls `setAllPlayersMultiactive()`), then `$this->gamestate->setPlayerNonMultiactive($this->getCurrentPlayerId(), 'next');` in the action.
- Private states: `stX($playerId)` and `argX($playerId)` of a `private` state receive the player id as their parameter; moves use transition names (`nextPrivateState($playerId, 'chooseSecond')`).
- Skipping with `_no_notify`: the `st` method re-calls its own `arg` method and then `nextState(...)`.
- Reading the state: `$this->gamestate->state()['name']`.
- Ids were shared through `define("STATE_PLAYER_TURN", 2);` inside an `if (!defined('STATE_END_GAME')) { ... }` guard, because the file is included several times.
- End scoring: state 98 `endScore` calling `stEndScore`. Debug trick from the wiki: temporarily make it an `activeplayer` state and comment out its `nextState` so the game stops there and can be reloaded repeatedly.
- Legacy stats inside `st` methods use the old argument order: `$this->incStat(1, 'turns_number', $playerId)`.

## 19. Unclear / verify list

Settled (confirmed against `_ide_helper.php`, 2026-12-21; full index in [api-signatures.md](api-signatures.md)):

- **`transitions:` constructor argument**: it is a real parameter of `States\GameState::__construct` (`public array $transitions = []`). The full parameter list is in section 3. Returning class names is still preferred.
- **`getRandomZombieChoice(array $choices): mixed` / `getBestZombieChoice(array $choices, bool $reversed = false): mixed`**: public methods of the state base class; behaviour as in section 10 (ties are broken randomly).
- **`$this->game->...` versus direct access**: the state base class declares `public Bga $bga` and `public ?GameStateMachine $gamestate`, and also direct `globals`, `notify`, `legacy`, `tableOptions`, `userPreferences`, `tableStats`, `playerStats`, `deckFactory`, `counterFactory`, `playerScore`, `playerScoreAux`. So `$this->bga->playerScore`, `$this->playerScore`, `$this->gamestate->...` and the `$this->game->...` forms are all valid in a state class. `db`, `data`, `logs`, `tournament`, `itemManagerFactory` and `debug` are reachable only as `$this->bga->...` from a state.
- **`ST_END_GAME`**: not a framework constant. The generated `EndScore.php` defines it itself (`const ST_END_GAME = 99;`). `return 99;` is equivalent.
- **Exceptions**: `Bga\GameFramework\UserException`, `SystemException`, `VisibleSystemException` (constructor `(string|NotificationMessage $message)`) are current; `\BgaUserException`, `\BgaSystemException`, `\BgaVisibleSystemException` and `\feException` are tagged deprecated.
- **Private-state transition argument**: `nextPrivateState*` accept a transition name, a state id or a class name (type `int|string`), so both forms shown by the docs are legal by signature.

Still open:

- **Private parallel state example**: the official page itself says its master-state example "has not been verified with the new framework". The injected-parameter and action-scoping rules for private states in section 13 combine the official parameter lists with the legacy wiki's statement that master-state actions are unavailable to players in a private state.
- **Zombie in a multiactive/private state**: no official example; the Hearts tutorial leaves it empty at first. The pattern shown (default choice, then deactivate the player) follows from the documented APIs.
- **Returning a state from an action in a multiactive state**: not described; documented multiactive examples use `setPlayerNonMultiactive(..., $nextState)` and return nothing.
- **`description` for PRIVATE states**: legacy wiki says only `descriptionmyturn` is needed; the official page does not address it.
- **Order of `getArgs` and `onEnteringState`**: the "args first" statement comes from the legacy wiki; the modern `array $args` injection is consistent with it.
## Sources

- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-state-classes/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/ (game states and active players, private parallel states, undo, exceptions)
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/actions/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/notify/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/players/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/player-score/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/player-score-aux/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/debug/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/
- https://doc.studio.boardgamearena.com/framework-documentation/
- Cross-checked (outside the assigned scope, for consistency only): https://doc.studio.boardgamearena.com/framework-documentation/back-end/zombie-mode/ and the official Reversi and Hearts tutorials
- Legacy wiki (deprecated page): https://en.doc.boardgamearena.com/Your_game_state_machine:_states.inc.php
- Legacy wiki (deprecated page): https://en.doc.boardgamearena.com/Players_actions:_yourgamename.action.php
- Legacy wiki: https://en.doc.boardgamearena.com/Studio_file_reference
