# Front-end: the client `Game` class (`modules/js/Game.js`)

Dense reference for the BGA Studio client-side game interface. Based on the current official docs (doc.studio.boardgamearena.com); things marked **legacy** are the older Dojo/`.tpl` way that you will still meet in existing games and in the community wiki (some legacy names are recognition aids from outside the sources read; see the provenance note in section 21). Things marked **Unclear / verify** are places where the docs are silent or contradict themselves: check them against `bga-framework.d.ts` or a running Studio table before relying on them.

Companion files: [frontend-libs.md](frontend-libs.md) (component libraries), [frontend-art-css-mobile.md](frontend-art-css-mobile.md) (assets, CSS, mobile, TS/SCSS build).

## Table of contents

1. [Mental model](#1-mental-model)
2. [Module structure and loading](#2-module-structure-and-loading)
3. [The `bga` object: sub-component map](#3-the-bga-object-sub-component-map)
4. [Constructor and `setup(gamedatas)`](#4-constructor-and-setupgamedatas)
5. [Building the game area DOM (`gameArea`)](#5-building-the-game-area-dom-gamearea)
6. [Client-side state handling (`states`)](#6-client-side-state-handling-states)
7. [Status bar (`statusBar`)](#7-status-bar-statusbar)
8. [Performing actions (`actions`)](#8-performing-actions-actions)
9. [Notifications (`notifications`)](#9-notifications-notifications)
10. [Player panels (`playerPanels`)](#10-player-panels-playerpanels)
11. [Player helpers (`players`) and `gamedatas`](#11-player-helpers-players-and-gamedatas)
12. [Messages and dialogs (`dialogs`)](#12-messages-and-dialogs-dialogs)
13. [Images (`images`)](#13-images-images)
14. [Sounds (`sounds`)](#14-sounds-sounds)
15. [3D view (`display3D`)](#15-3d-view-display3d)
16. [Table options and user preferences](#16-table-options-and-user-preferences)
17. [Interface utilities (`gameui`): tooltips, animation flags, locking, resize](#17-interface-utilities-gameui)
18. [Translations and client-side text formatting](#18-translations-and-client-side-text-formatting)
19. [Replay / archive / tutorial globals](#19-replay--archive--tutorial-globals)
20. [Client-side unit testing (Vitest + jsdom)](#20-client-side-unit-testing-vitest--jsdom)
21. [Legacy to modern cheat sheet](#21-legacy-to-modern-cheat-sheet)
22. [Unclear / verify list](#22-unclear--verify-list)
23. [Sources](#sources)

---

## 1. Mental model

- The front-end entry point is **`modules/js/Game.js`**, an ES module that must export a class named **`Game`**.
- The framework constructs `Game` with one argument, the **`bga`** object. Everything the framework offers hangs off it (`this.bga.statusBar`, `this.bga.actions`, ...). There is no base class to extend and no implicit `this.xxx` framework methods on your class.
- `Game.js` has three jobs: decide which UI interactions call the server, react to server notifications by updating the DOM, and build the interface from `gamedatas`.
- The server never returns data from an action call. All results come back as **notifications**.
- The whole page HTML for the game is generated in JS inside `setup` (no `.tpl` / `.view.php` in modern projects).

## 2. Module structure and loading

### Skeleton

```js
// 1. Library imports: top of file, BEFORE any class declaration (top-level await).
/** @type {typeof globalThis.BgaAnimations} */
const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
const [Counter, Stock] = await importDojoLibs(['ebg/counter', 'ebg/stock']);

// 2. Your own modules (relative path, explicit .js extension in JS projects).
import { PlayerManager, PlayerTable } from './PlayerManager.js';

// 3. Optional per-state classes (see section 6).
class PlayerTurn {
    constructor(game, bga) { this.game = game; this.bga = bga; }
    onEnteringState(args, isCurrentPlayerActive) {}
    onLeavingState(args, isCurrentPlayerActive) {}
}

// 4. The exported Game class.
export class Game {
    constructor(bga) {
        this.bga = bga;
        this.bga.states.register('PlayerTurn', new PlayerTurn(this, bga));
    }

    setup(gamedatas) {
        this.gamedatas = gamedatas;
        // build DOM, panels, libs, then:
        this.setupNotifications();
    }

    setupNotifications() {
        this.bga.notifications.setupPromiseNotifications();
    }

    async notif_somethingHappened(args) { /* update DOM */ }
}
```

### Rules

| Topic | Rule |
|---|---|
| Entry file | `modules/js/Game.js`. |
| Required export | A class called `Game`. Other classes may live in the same file. |
| Splitting code | Put classes in other files under `modules/js/`, `export class X {...}`, and `import { X } from "./X.js";` at the top of `Game.js`. Several classes can be exported from one file. |
| ESM libs (`bga-*`) | `await globalThis.importEsmLib('<name>', '1.x')`. Returns the module namespace. Annotate with `/** @type {typeof globalThis.BgaXxx} */` and drop the lib's `.d.ts` into the project root for typing. |
| UMD / Dojo libs (`ebg/*`) | `await importDojoLibs(['ebg/scrollmap', 'ebg/zone'])` returns the constructors in the same order. Loading them also exposes `ebg.scrollmap`, `ebg.zone`, etc. `ebg.counter` is always available without importing. |
| Where to load | Top of `Game.js`, before class declarations. In TypeScript projects: in `src/ts/libs.ts`, re-exported and imported from `Game.ts`. |
| When to instantiate | Create lib managers/containers inside `setup`, after the HTML they attach to has been inserted. |
| Browser console | With ES modules your game object is not merged into the global `gameui`; it is reachable as `gameui.GameModule` (per the community TS page). |

**Legacy:** the old entry file was `<gamename>.js`, a Dojo `define([...])` module whose game object inherited the framework methods (`this.addActionButton`, `this.bgaPerformAction`, `this.format_block`, ...). Many official examples still use the object-literal form (`setup: function(gamedatas) {...},`); translate them to class methods.

### Conventional method layout in `Game`

| Member | Purpose | Required |
|---|---|---|
| `constructor(bga)` | Store `bga`, declare interface-wide fields, register state classes, set `userPreferences.onChange`. | yes |
| `setup(gamedatas)` | Build the interface for the current situation. | yes |
| `onEnteringState(stateName, args)` | Per-state UI changes on entry. | optional (not needed with state classes) |
| `onLeavingState(stateName)` | Per-state cleanup. | optional (not needed with state classes) |
| `onUpdateActionButtons(stateName, args)` | Add action buttons / highlight elements. | optional (not needed with state classes) |
| utility methods | Your helpers. | |
| player action handlers | DOM event handlers that call `performAction`. | |
| `setupNotifications()` | Wire notification handlers. You call it yourself, normally at the end of `setup`. | conventional |
| `notif_<name>(args, notif)` | Notification handlers. | |

## 3. The `bga` object: sub-component map

| Component | Use it for |
|---|---|
| `this.bga.statusBar` | Status bar prompt text and action buttons. |
| `this.bga.gameArea` | Root element of the game area; last-turn and win-condition banners. |
| `this.bga.playerPanels` | Per-player panel elements, score counters, automaton panels. |
| `this.bga.players` | Player data, names, avatars, ids/numbers, active/spectator checks. |
| `this.bga.actions` | Send actions to the server, check whether an action is allowed. |
| `this.bga.states` | Register state classes, client states, current state names. |
| `this.bga.notifications` | Register notification handlers with timing. |
| `this.bga.dialogs` | Warning messages, confirmation / choice / custom dialogs. |
| `this.bga.tableOptions` | Table option values, real-time vs turn-based, game version, language. |
| `this.bga.userPreferences` | Read / write / observe user preferences, toggle their visibility. |
| `this.bga.sounds` | Sound preloading and playback. |
| `this.bga.images` | Image preloading and URLs. |
| `this.bga.display3D` | 3D view rotation, pan, zoom, mouse controls. |
| `this.bga.gameui` | Grab bag: tooltips, animation flag, wait, resize callback, lock check, panel enable/disable, `notifqueue`. |

These fourteen are exactly the members of the `Bga` interface in `bga-framework.d.ts`. Exact signatures of every member: [api-signatures.md](api-signatures.md) Part B.

## 4. Constructor and `setup(gamedatas)`

### `constructor(bga)`

Keep `this.bga = bga;` so every method and helper class can reach the framework. Do things that do not need the DOM or game data here: register state classes (`this.bga.states.register(...)`), set `this.bga.userPreferences.onChange`, initialise fields.

### `setup(gamedatas: object)`

Builds the entire interface for the **current** game situation. It is called every time the interface is (re)displayed:

- at game start,
- when a player opens the table later,
- on page refresh (F5),
- after a server-side **Undo**.

`gamedatas` is whatever the PHP `getAllDatas` returned plus framework-added data (notably `gamedatas.players`, keyed by **player id**, and `gamedatas.playerorder`).

Typical order inside `setup`:

1. Insert the game HTML into `this.bga.gameArea.getElement()`.
2. Loop over players: fill player panels, create counters, create per-player boards.
3. Create lib managers and stocks (animation manager first), fill them from `gamedatas`.
4. Tune preloading (`images.dontPreloadImages`, `images.preloadImages`, `sounds.*`).
5. Call `this.setupNotifications()`.
6. `BgaAutofit.init()` last, if used.

After `setup`, the framework calls `onEnteringState` for the current state (this also happens on refresh).

**Player id vs player number.** Modern docs strongly prefer the **player number** (`playerNo`, seat-like small integer) for DOM ids and notification payloads, and convert at the boundary:

```js
for (const player of Object.values(gamedatas.players)) {
    const playerNo = this.bga.players.getPlayerNoById(Number(player.id));
    // use playerNo for element ids such as `hand_p${playerNo}`
}
```

Never treat the keys of `gamedatas.players` as player numbers.

## 5. Building the game area DOM (`gameArea`)

Modern projects have **no template file**. Build HTML strings (template literals, with `_()` for visible text) and insert them into the game area element.

| Method | Signature | Notes |
|---|---|---|
| `getElement` | `this.bga.gameArea.getElement(): HTMLDivElement` | The div your game markup goes into. |
| `addLastTurnBanner` | `addLastTurnBanner(message?: string, args?: any): void` | Predefined banner. Default text is "This is the last turn!". `args` are substituted into `${...}` placeholders the same way as for the win banner. |
| `removeLastTurnBanner` | `removeLastTurnBanner(): void` | Use when the action that triggered the last turn is undone/cancelled. |
| `addWinConditionBanner` | `addWinConditionBanner(message: string, args?: any): void` | For games with several win conditions: says which one triggered. `message` is required here (confirmed against `bga-framework.d.ts`). |

```js
setup(gamedatas) {
    this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
        <div id="table">
            <div class="round-counter">${_('Round')} ${gamedatas.currentRound}/${gamedatas.totalRound}</div>
            <div id="board"></div>
            <div id="player-tables"></div>
        </div>`);
}

// later, e.g. in a notification:
this.bga.gameArea.addLastTurnBanner(_('This is the last turn! (deck is empty)'));
this.bga.gameArea.addWinConditionBanner(
    _('${player_name} wins by reaching the last space'),
    { player_name: this.bga.players.getFormattedPlayerName(winnerId) },
);
```

**Legacy (recognise, do not write):** `<game>_<game>.tpl` held raw HTML with `{UPPERCASE}` phplib variables and `<!-- BEGIN block -->...<!-- END block -->` repeatable blocks; `<game>.view.php` filled them (`$this->tpl['X'] = self::_("...")`, `$this->page->begin_block(tplname, block)`, `insert_block(block, [vars])`, `reset_subblocks(block)` for nested blocks). JS templates were globals declared in the `.tpl` (`var jstpl_disc = '<div ... id="disc_${xy}"></div>';`) and inserted with `dojo.place(this.format_block('jstpl_disc', {...}), 'discs')`. All of this is replaced by template literals plus `insertAdjacentHTML` in `setup`. Both files are officially deprecated.

Guideline carried over from the old docs and still valid: generate only the base layout and permanent elements up front; elements that come and go (cards, tokens) are created by the JS that also handles notifications, so the logic is written once.

## 6. Client-side state handling (`states`)

Two styles. Pick one per state; state classes are the modern recommendation for splitting code.

### 6a. Methods on `Game` (single switch style)

| Method | Signature | When it is called |
|---|---|---|
| `onEnteringState` | `(stateName: string, args: { args: {[key: string]: any} \| null }): void` | On every state entry, and once after `setup` for the current state. The PHP state arguments are at **`args?.args`**. |
| `onLeavingState` | `(stateName: string): void` | On leaving a state; use for cleanup. |
| `onUpdateActionButtons` | `(stateName: string, args: object \| null): void` | Whenever the active / multi-active player set changes. Here `args` **is** the PHP state args object directly (not wrapped) and can be `null` (game-type states, or no args function). |

Ordering gotchas:

- In an `ACTIVE_PLAYER` state, `onUpdateActionButtons` runs **before** `onEnteringState`.
- In a `MULTIPLE_ACTIVE_PLAYER` state, players are **not yet active** when `onEnteringState` runs. Anything depending on active/inactive status must go in `onUpdateActionButtons`. For active-independent initialisation in `onEnteringState`, test `!this.bga.players.isCurrentPlayerSpectator()` instead of `isCurrentPlayerActive()`.
- In multi-active states `onUpdateActionButtons` is also called when *another* player becomes inactive, and call ordering differs between arriving by transition and arriving by page reload. Write it idempotently.

```js
onEnteringState(stateName, args) {
    switch (stateName) {
        case 'PlayerTurn':
            if (this.bga.players.isCurrentPlayerActive()) {
                this.showPossibleMoves(args?.args?.possibleMoves ?? []);
            }
            break;
    }
}

onUpdateActionButtons(stateName, args) {
    if (!this.bga.players.isCurrentPlayerActive()) return;
    if (stateName === 'PlayerTurn') {
        this.bga.statusBar.addActionButton(_('Pass'), () => this.bga.actions.performAction('actPass'));
    }
}
```

### 6b. JS state classes

`this.bga.states.register(stateIdOrName: string | number, stateClass: StateClass<any>): void` links an **instance** to a state. Call it in the `Game` constructor. The framework then calls the instance's hooks automatically.

Shape of a state class (confirmed against `bga-framework.d.ts`). The first hook parameter is the state's args **directly** (type `TArgs`, not wrapped in `{ args: ... }` as in 6a), and the instance also gets an `args` property that the framework fills automatically:

```ts
interface StateClass<TArgs> {
  onEnteringState?(args: TArgs, isCurrentPlayerActive: boolean): void;
  onLeavingState?(args: TArgs, isCurrentPlayerActive: boolean): void;
  onPlayerActivationChange?(args: TArgs, isCurrentPlayerActive: boolean): void;
  args?: TArgs;
}
```

| Hook on the state class | Signature | Meaning |
|---|---|---|
| `onEnteringState` | `(args, isCurrentPlayerActive)` | Entering this state. |
| `onLeavingState` | `(args, isCurrentPlayerActive)` | Leaving this state. |
| `onPlayerActivationChange` | `(args, isCurrentPlayerActive)` | Only for `MULTIPLE_ACTIVE_PLAYER` states: the current player became active or inactive. Delete it for other state types. The docs suggest calling `this.onPlayerActivationChange(args, isCurrentPlayerActive)` at the end of `onEnteringState` in multi-active states. |

```js
class PlayDisc {
    constructor(game, bga) { this.game = game; this.bga = bga; }

    onEnteringState(args, isCurrentPlayerActive) {
        if (isCurrentPlayerActive) {
            this.updatePossibleMoves(args.possibleMoves);
        }
    }
    onLeavingState(args, isCurrentPlayerActive) {
        this.updatePossibleMoves([]);
    }
    updatePossibleMoves(moves) { /* toggle .selectable on squares */ }
}
// in Game constructor:
this.bga.states.register('PlayDisc', new PlayDisc(this, this.bga));
```

States that need no client behaviour (for example a pure game state such as "next player") need no class.

Other `states` members:

| Member | Signature | Returns / effect |
|---|---|---|
| `getCurrentMainStateName` | `(): string` | Current main state name, ignoring private states. |
| `getCurrentPlayerStateName` | `(): string` | Current player's state name (the private state name if there is one). |
| `getStateClass` | `(stateName: string): Object` | Registered instance for that state. |
| `getCurrentMainStateClass` | `(): Object` | Instance for the main state (ignores private states). |
| `getCurrentPlayerStateClass` | `(): Object` | Instance for the player's state (private state if any). |
| `getStateClasses` | `(): Object[]` | All registered instances (useful as notification `handlers`). |
| `logger` | property, `Function` | `this.bga.states.logger = console.log` prints state-change debug info. Remove before production. |

### 6c. Client states

A client state simulates a state transition without contacting the server, for multi-step input (select a worker, then a destination, then send one action). There is no PHP counterpart. A client state can have a JS state class if the name given to `setClientState` matches a registered class.

| Method | Signature | Notes |
|---|---|---|
| `setClientState` | `(stateName: string, args: Object): void` | `args` can carry `descriptionmyturn` (status bar text, supports `${you}`) and a nested `args` object for extra placeholders. |
| `restoreServerGameState` | `(): void` | Leave the client state and return to the real server state (cheap "cancel"). |
| `isOnClientState` | `(): boolean` | Whether the current state is a client state. |

```js
this.bga.states.setClientState('client_playerPicksLocation', {
    descriptionmyturn: _('${you} must select a location for card ${card_number}'),
    args: { card_number: 5 },
});
// cancel button:
this.bga.statusBar.addActionButton(_('Cancel'), () => this.bga.states.restoreServerGameState(), { color: 'secondary' });
```

## 7. Status bar (`statusBar`)

Only three methods are documented.

| Method | Signature | Notes |
|---|---|---|
| `setTitle` | `setTitle(title: string, args?: object)` | Replaces the prompt. Understands `${you}`, `${actplayer}` and any key present in `args`. Choose the "my turn" vs "other player" wording yourself with `isCurrentPlayerActive()`. |
| `addActionButton` | `addActionButton(label: string, callback: Function, params?: object): HTMLButtonElement` | Adds a button and returns the element. `label` may be HTML (icons); pass translated text. `callback` must be a function (a method-name string is not accepted). |
| `removeActionButtons` | `removeActionButtons()` | Removes every button from the bar. |

`addActionButton` `params`:

| Key | Type | Default | Meaning |
|---|---|---|---|
| `color` | `'primary' \| 'secondary' \| 'alert'` | `'primary'` | Blue / gray / red. |
| `id` | `string` | none | DOM id. Without it, keep the returned element reference. |
| `classes` | `string \| string[]` | none | Extra classes, e.g. `'disabled blinking'` or `['disabled', 'blinking']`. |
| `destination` | `HTMLElement` (an element, not an id string, per `bga-framework.d.ts`) | status bar (`document.getElementById('generalactions')`) | Put the button somewhere else. |
| `title` | `string` | none | Plain-text description; set it when the label is an icon (accessibility). |
| `disabled` | `boolean` | `false` | Disabled look and the callback will not run. |
| `tooltip` | `string` | none | Button tooltip. |
| `confirm` | `string \| (() => string \| undefined \| null)` | none | Ask for confirmation before running the callback. A function can return `null` / `undefined` to skip the confirmation. |
| `autoclick` | `boolean \| { abortSignal?: AbortSignal, pausable?: boolean }` | off | Auto-click after a short countdown (for confirm buttons). `pausable: true` adds a pause control. `abortSignal` lets another button cancel the timer; use it only when `pausable` is not enough. Falsy values (`false`, `null`) disable it. |

```js
// prompt
this.bga.statusBar.setTitle(
    this.bga.players.isCurrentPlayerActive()
        ? _('${you} must take ${card_name}')
        : _('${actplayer} must take ${card_name}'),
    args,
);

// conditional confirmation
this.bga.statusBar.addActionButton(
    _('Discard selected cards'),
    () => this.bga.actions.performAction('actDiscard', { cardIds: this.getSelectedCardIds().join(',') }),
    { confirm: () => this.getSelectedCardIds().length === 0 ? _('Discard nothing?') : null },
);

// auto-confirm driven by a user preference (id 100 is your own)
const auto = this.bga.userPreferences.get(100) == 1;
this.bga.statusBar.addActionButton(_('Confirm'),
    () => this.bga.actions.performAction('actConfirm', {}),
    { autoclick: auto ? { pausable: true } : false });

// manual stop button
const abort = new AbortController();
this.bga.statusBar.addActionButton(_('Confirm'), () => this.bga.actions.performAction('actConfirm', {}),
    { autoclick: { abortSignal: abort.signal } });
this.bga.statusBar.addActionButton(_('Let me think!'), () => abort.abort(), { color: 'secondary' });
```

**Legacy:** `addActionButton(id: string, label: string, method: string | Function, destination?: string, blinking?: boolean, color?: string): void` with positional args (signature confirmed against `bga-framework.d.ts`, where it is tagged deprecated in favour of `this.bga.statusBar.addActionButton`) and string colours such as `'blue'`/`'gray'`/`'red'`; `updatePageTitle()` (deprecated: use `statusBar.setTitle`); direct edits of `#pagemaintitletext`.

## 8. Performing actions (`actions`)

### `performAction`

```
this.bga.actions.performAction(
    action: string,
    args?: object,
    options?: { lock?: boolean, checkAction?: boolean, checkPossibleActions?: boolean, ignoreDefaultErrorHandler?: boolean }
): Promise<any>   // d.ts: "or undefined if there is no call (prevented by checkAction/checkPossibleActions)"
```

| Parameter | Meaning |
|---|---|
| `action` | Action name exactly as listed in the current state's possible actions (convention: `actSomething`). |
| `args` | Parameters sent to the PHP action. Omit or pass `undefined` if none. |
| `options.lock` | Default `true`. Locks the interface until the action and its notifications finish, so further clicks are refused. `false` means you manage concurrency yourself. |
| `options.checkAction` | Default `true`. Requires the action to be possible **and** the player to be active (same as `checkAction()` below). Turn off only for genuine out-of-turn actions. |
| `options.checkPossibleActions` | Default `false`. Requires only that the action is in the possible-action list (player may be inactive). |
| `options.ignoreDefaultErrorHandler` | When `true`, the framework does not display the server error itself. |

Forbidden argument names (they collide with PHP "magic" parameters): `args`, `activePlayerId`, `active_player_id`, `currentPlayerId`, `current_player_id`, `activePlayerNo`, `active_player_no`, `currentPlayerNo`, `current_player_no`.

Rules:

- Call it **only in response to a real user input**. Never from a loop, a callback chain, a notification handler, or `onEnteringState` / `onUpdateActionButtons` / `onLeavingState`. Doing so causes race conditions and breaks replays and tutorials.
- It is asynchronous: do nothing after the call except `return`. Follow-up logic goes in `.then()` / `.catch()` (or after `await`).
- The promise resolves to nothing useful (typed `Promise<any>`). The PHP action cannot return data; use notifications. When a client-side check blocks the call, `bga-framework.d.ts` says the return value is `undefined` rather than a promise, so do not chain `.then()` blindly on a call that may be refused; `await` is safe either way.
- On failure the framework already shows the error. `.catch(({ message, args }) => ...)` is for your own cleanup; do not display the message again unless you set `ignoreDefaultErrorHandler: true`.

Argument encoding recipes:

| Server-side parameter | Client-side value |
|---|---|
| plain scalar | `{ id: this.selectedCardId }` |
| int array (`#[IntArrayParam]`) | `{ ids: this.selectedCardIds }` (a real array) |
| JSON object (`#[JsonParam]`) | `{ answer: JSON.stringify(obj) }` |

```js
// standard
this.bga.actions.performAction('actPlayCard', { id: cardId })
    .then(() => this.unselectAll())
    .catch(() => { this.selectedCardId = undefined; });

// inactive player changing their mind in a multi-active state
this.bga.actions.performAction('actChangeMind', {}, { checkAction: false, checkPossibleActions: true });

// side action unrelated to game flow: no lock, no check
this.bga.actions.performAction('actSetAutoBid', { alwaysBidUntil: 500 }, { lock: false, checkAction: false });
```

### `checkAction` and `checkPossibleActions`

| Method | Signature | Returns `false` when... |
|---|---|---|
| `checkAction` | `checkAction(action: string, nomessage?: boolean): boolean` | (1) the interface is locked: shows "An action is already in progress" unless `nomessage`; (2) the player is not active: shows "This is not your turn" unless `nomessage`; (3) the action is not possible in this state: **always** shows "This move is not authorized now". |
| `checkPossibleActions` | `checkPossibleActions(action: string): boolean` | The action is not possible in this state (always shows the "not authorized" error). Ignores whether the player is active **and ignores the interface lock**. |

`performAction` already runs `checkAction` by default, so explicit calls are only needed to guard purely client-side steps (for example before entering a client state).

**Legacy:** `this.bgaPerformAction(action, args, params)` (same idea, inherited method) and, older still, `this.ajaxcall('/game/game/action.html', {...lock: true}, this, onSuccess, onError)` guarded by `this.checkAction(...)`. Both are declared and tagged deprecated in `bga-framework.d.ts`: `bgaPerformAction(action: string, args?: any, params?: { lock?, checkAction?, checkPossibleActions? }): Promise<any>` and `ajaxcall(url: string, args: object, bind: GameGui, resultHandler: (result: any) => void, allHandler?: (err: any, result?: any) => void): void`. Porting note from the stub: with `performAction` the value received in `.catch` is `{ message, args }`, where `bgaPerformAction` gave just `message`.

## 9. Notifications (`notifications`)

Notifications are processed strictly in the order the PHP code sent them. By default they are handled immediately one after another; you add timing so players can follow what happened.

### 9a. Recommended: `setupPromiseNotifications`

```
this.bga.notifications.setupPromiseNotifications(params = undefined)
```

Scans the handler objects for methods whose name starts with the prefix and subscribes each one to the notification of the same name (`notif_playedCard` handles `playedCard`). Every notification registered this way is **synchronous** (the queue waits for it) and lasts at least a minimum time.

| Param | Default | Meaning |
|---|---|---|
| `prefix` | `'notif_'` | Method-name prefix used for auto-wiring. |
| `minDuration` | `500` | Minimum ms a notification occupies the queue when it has log text. Applies only while animations are active. |
| `minDurationNoText` | `1` | Same, for notifications with an empty log message. |
| `handlers` | the game object | Array of objects to scan, e.g. `[this, ...this.bga.states.getStateClasses()]` or `[this.notificationsManager]`. |
| `logger` | `null` | Debug logger, e.g. `console.log` or `console.warn`. |
| `ignoreNotifications` | `[]` | Notification names to skip; subscribe to those manually. |
| `onStart` | `undefined` | `(notifName: string, msg: string, args: any) => any`, called when a notification starts (three parameters, confirmed against `bga-framework.d.ts`). |
| `onEnd` | `undefined` | Same signature, called when it ends. |

Handler contract:

- Signature `notif_<name>(args, notif)`. `args` is the notification argument object. The optional second parameter is the full notification. `bga-framework.d.ts` declares it as `Notif<T>` with exactly these fields: `type`, `log`, `args`, `bIsTableMsg` (true for a notification sent to everybody), `move_id`, `time` (UNIX timestamp), `uid`.
- If the handler returns a Promise, the notification ends when **both** the promise settles and the minimum duration has elapsed. If it returns nothing, it ends after the minimum duration.
- A handler that returns a promise is responsible for resolving immediately when animations are off (fast replay, hidden tab). `bga-animations`, `bga-cards`, `bga-dice` and `this.bga.gameui.wait()` do this for you; custom animations must check `this.bga.gameui.bgaAnimationsActive()`.
- If the same `notif_x` exists on several handler objects (Game and state classes), **all of them are called**.

```js
setupNotifications() {
    this.bga.notifications.setupPromiseNotifications({
        minDuration: 800,
        handlers: [this, ...this.bga.states.getStateClasses()],
        // logger: console.log,
    });
}

async notif_playedCard(args, notif) {
    await this.getPlayerTable(args.playerNo).playCard(args.card);
    await this.bga.gameui.wait(300);      // extra pause, skipped automatically in fast replay
}
```

`this.bga.gameui.wait(delay)` returns a promise resolved after `delay` ms, or immediately when animations are inactive.

### 9b. Manual subscription (older style, still valid)

```js
setupNotifications() {
    dojo.subscribe('playDisc', notif => this.notif_playDisc(notif));
    this.bga.gameui.notifqueue.setSynchronous('playDisc', 500);   // wait 500 ms after the handler
}
notif_playDisc(notif) {
    this.addDiscOnBoard(notif.args.x, notif.args.y, notif.args.playerNo);
}
```

Note the different handler shape: a manually subscribed handler receives the **whole `notif` object** and reads `notif.args.xxx`; an auto-wired promise handler receives `args` first.

| Call | Meaning |
|---|---|
| `dojo.subscribe(notif_type, handler)` | Subscribe `handler(notif)` to a notification name. |
| `this.bga.gameui.notifqueue.setSynchronous(type, durationMs)` | Pause the queue for a fixed time after the handler. |
| `this.bga.gameui.notifqueue.setSynchronous(type)` | Dynamic duration: the handler **must** call `setSynchronousDuration`, otherwise the game stays paused forever. |
| `this.bga.gameui.notifqueue.setSynchronousDuration(ms)` | Set the duration from inside the handler (from `notif.args`, from an animation's duration, or `0` when your work is finished). Make sure every code path, including fast replay, reaches it. |

Typing caveat (checked against `bga-framework.d.ts`): the three queue methods are declared on a class `GameNotifQueue` (`setSynchronous(notif_type: string, duration?: number): void`, `setSynchronousDuration(duration: number): void`, `setIgnoreNotificationCheck(notif_type: string, predicate: (notif: object) => boolean): void`), but `GameGui` has **no declared `notifqueue` property**. The property path comes from the prose docs; in TypeScript it needs a cast such as `(this.bga.gameui as any).notifqueue`.

### 9c. Ignoring notifications

```
this.bga.gameui.notifqueue.setIgnoreNotificationCheck(notif_type: string, predicate: (notif) => boolean)
```

The predicate is evaluated before each notification of that type; when it returns `true` the notification is dropped (neither logged nor handled). Confirmed against `bga-framework.d.ts`: "Ignore notification if predicate is true"; it also notes this cannot be used for synchronous unbound notifications. Classic use: skip the public "someone drew a card" notification for the player who also receives the private version.

```js
this.bga.gameui.notifqueue.setIgnoreNotificationCheck('dealCard',
    notif => notif.args.playerNo === this.bga.players.getCurrentPlayerNo());
```

Gotchas:

- Prefer the server-side `_private` argument of `notify->all`, which removes the need to ignore anything. An ignored notification was still **sent** to the browser, so it must not contain secrets.
- On reload (F5, or opening a turn-based game) old notifications are replayed as history only to rebuild the log, with all arguments stripped except `player_id`, `i18n` and those used in the message. If your predicate reads `playerNo`, keep it in the payload with `'preserve' => ['playerNo']` on the PHP side.
- Do not combine an ignore predicate with dynamic `setSynchronous(type)` (no duration): when the notification is ignored the handler never runs, `setSynchronousDuration` is never called and the interface stays locked. Workaround: `setSynchronous(type, 5000)` (any large dummy value) and still set the real duration inside the handler.

### 9d. Predefined and reserved notification names

| Name | Effect |
|---|---|
| `message` | Log-only notification. Any unhandled notification behaves the same, but use this name for clarity. |
| `simplePause` | Delays the queue; requires a `time` argument in ms. |
| `tableWindow` | Shows a scoring dialog (see section 12). |

Reserved by the framework, never use as your own notification names: `gameStateChange`, `gameStateChangePrivateArg`, `gameStateMultipleActiveUpdate`, `newActivePlayer`, `playerstatus`, `yourturnack`, `clockalert`, `tableInfosChanged`, `playerEliminated`, `tableDecision`, `archivewaitingdelay`, `end_archivewaitingdelay`, `replaywaitingdelay`, `end_replaywaitingdelay`, `replayinitialwaitingdelay`, `end_replayinitialwaitingdelay`, `aiPlayerWaitingDelay`, `replay_has_ended`, `updateSpectatorList`, `wouldlikethink`, `updateReflexionTime`, `undoRestorePoint`, `resetInterfaceWithAllDatas`, `zombieModeFail`, `zombieModeFailWarning`, `aiError`, `skipTurnOfPlayer`, `zombieBack`, `allPlayersAreZombie`, `gameResultNeutralized`, `playerConcedeGame`, `showTutorial`, `showCursor`, `showCursorClick`, `skipTurnOfPlayerWarning`, `banFromTable`, `resultsAvailable`, `switchToTurnbased`, `newPrivateState`, `infomsg`.

### 9e. Log formatting

- The log line is the notification's message with `${key}` placeholders filled from its args; `player_name` style arguments are coloured by the framework.
- To render a notification message yourself (for example into `showMessage`), the documented call is `this.bga.gameui.format_string_recursive(notif.log, notif.args)`.
- Log-format hook (confirmed against `bga-framework.d.ts`): the game declares `bgaFormatText(log: string, args: any): { log: string; args: any; }`. It is called at the beginning of each `format_string_recursive` call, lets you rewrite the log text and its args before display (for example to turn a card id into an icon), and **must** `return { log, args };`. `format_string_recursive(log: string, args: any): string` itself is tagged deprecated as an override point ("use bgaFormatText instead"). Remaining doubt: the stub declares the hook on `GameGui`; that it is picked up from a module-style `Game` class is implied, not stated, so check once on a running table.

**Legacy names:** `this.bgaSetupPromiseNotifications(...)` (deprecated; now `this.bga.notifications.setupPromiseNotifications`), `this.notifqueue.*` (now `this.bga.gameui.notifqueue.*`). `bgaPlayDojoAnimation(anim: DojoAnimation): Promise<any>` (promise wrapper for Dojo animations) is on `gameui` and is not deprecated.

## 10. Player panels (`playerPanels`)

| Method | Signature | Notes |
|---|---|---|
| `getElement` | `this.bga.playerPanels.getElement(playerId: number): HTMLDivElement` | The div inside a player's panel reserved for your counters and indicators. |
| `getElementByNo` | `getElementByNo(playerNo: number): HTMLDivElement` | Same, by player number. Preferred when your logic uses numbers. |
| `getScoreCounter` | `getScoreCounter(player_id: number): Counter` | The built-in score counter (an `ebg.counter`). |
| `getScoreCounterByNo` | `getScoreCounterByNo(playerNo: number): Counter` | Same, by player number. |
| `addAutomataPlayerPanel` | `addAutomataPlayerPanel(id: number, name: string, params: { color?: string; iconClass?: string; score?: number; }): void` | Adds a panel for a bot/automaton. Use `0` or a negative id to avoid clashing with real player ids; the id is then valid for the panel element and score counter getters. `params`: `color` (string, default black), `iconClass` (class or space-separated classes for the avatar), `score` (number; when undefined the panel shows `-`). |

Panel state helpers live on `gameui`:

| Method | Signature | Notes |
|---|---|---|
| `disablePlayerPanel` | `this.bga.gameui.disablePlayerPanel(player_id: number): void` | Greys the panel out (passed / inactive player). Purely visual. |
| `enablePlayerPanel` | `this.bga.gameui.enablePlayerPanel(player_id: number): void` | Undo for one panel. |
| `enableAllPlayerPanels` | `this.bga.gameui.enableAllPlayerPanels(): void` | Undo for all. |
| `updatePlayerOrdering` | `this.bga.gameui.updatePlayerOrdering(): void` | Re-sorts panels to match `this.gamedatas.playerorder`. The framework calls it; call it yourself after changing `playerorder` in a notification. It can be overridden to change defaults or insert a non-player panel. (From the prose docs; not declared on `GameGui` in `bga-framework.d.ts`, unlike the three methods above.) |

```js
for (const player of Object.values(gamedatas.players)) {
    const playerNo = this.bga.players.getPlayerNoById(Number(player.id));
    this.bga.playerPanels.getElementByNo(playerNo).insertAdjacentHTML('beforeend', `
        <div class="panel-row">
            <div class="stone-icon stone-icon-${player.color}"></div>
            <span id="stonecount_p${playerNo}">0</span>
        </div>`);
    this.stoneCounters[playerNo] = new ebg.counter();
    this.stoneCounters[playerNo].create(`stonecount_p${playerNo}`);
}
this.bga.playerPanels.addAutomataPlayerPanel(0, 'Tom', { iconClass: 'tom-avatar', score: gamedatas.tom.score });
```

To treat the viewer's own panel differently, compare `playerNo` with `this.bga.players.getCurrentPlayerNo()` (which is `null` for spectators, so nothing matches).

**Legacy:** inserting into `'player_board_' + player_id` with `dojo.place`, and `this.scoreCtrl[player_id]` for the score counter.

## 11. Player helpers (`players`) and `gamedatas`

"Current player" = the person looking at this browser. "Active player" = whose turn it is.

| Method | Signature | Notes |
|---|---|---|
| `getCurrentPlayerId` | `(): number` | Viewer's player id. The viewer may be a spectator. |
| `getCurrentPlayerNo` | `(): number \| null` | Viewer's player number; `null` for a spectator. |
| `isCurrentPlayerSpectator` | `(): boolean` | True when the viewer is not a player at the table. |
| `isCurrentPlayerActive` | `(): boolean` | True when it is the viewer's turn. See the multi-active caveat in section 6. |
| `getActivePlayerId` | `(): number \| null` | Active player's id, or `null` when not in an `ACTIVE_PLAYER` type state. |
| `getActivePlayerNo` | `(): number \| null` | Same, as player number. |
| `getActivePlayerIds` | `(): number[]` | Ids of all currently active players (empty array if none). Use in multi-active states. |
| `getFormattedPlayerName` | `(playerId, params?): string` | HTML for the bold, coloured name. `params = { replaceByYou: true }` renders a coloured "You" instead. |
| `isPlayerActive` | `(player_id: number): boolean` | True when that player is currently active. |
| `getPlayerById` | `(playerId: number): P \| undefined` | Entry from `gamedatas.players`; `undefined` if that id is not at the table. |
| `getPlayerByNo` | `(playerNo: number): P \| undefined` | Same, by number. |
| `getPlayer` | `(playerId: number): P \| undefined` | Deprecated alias: use `getPlayerById`. |
| `getActivePlayer` | `(): P \| null` | Player data of the active player; `null` outside an `ACTIVE_PLAYER` state. |
| `getCurrentPlayer` | `(): P \| undefined` | Player data of the viewer; `undefined` for a spectator. |
| `getPlayerAvatarUrl` | `(playerId: number, size?: number): string` | Avatar URL; `size` is 32, 50, 92 or 184 (default). `playerId` 0 gives the default avatar. |
| `getPlayerNoById` | `(playerId): number \| null` | id to number. |
| `getPlayerIdByNo` | `(playerNo): number` | number to id. |

Types confirmed against `bga-framework.d.ts`: `P` is the `Player` type, `{ beginner: boolean; color: string; eliminated: number; id: string | number; is_ai: string; name: string; score: string; zombie: number; }` (note `id` may be a string and `score` **is** a string: convert before comparing or adding). `Gamedatas` declares `gamestate`, `gamestates`, `playerorder: number[]` and `players: { [playerId: number]: P }`.

`this.gamedatas` (a field you keep on the game object) holds the initial data from game start or refresh. You may update it to keep a client-side mirror, but this is rarely needed; change its structure carefully because framework functions read parts of it. In hotseat mode the framework does not keep a separate `gamedatas` per hotseat player; they share the main player's.

Read-only detection helper suggested by the docs:

```js
isReadOnly() {
    return this.bga.players.isCurrentPlayerSpectator()
        || typeof g_replayFrom != 'undefined'
        || g_archive_mode;
}
```

**Legacy:** `this.player_id`, `this.isSpectator`, `this.isCurrentPlayerActive()`, `this.getActivePlayerId()`, `this.gamedatas.players[id]`.

## 12. Messages and dialogs (`dialogs`)

BGA policy: the game log is the normal channel for information; pop-ups are intrusive. Avoid confirmation dialogs except for rare, game-ruining, easy-to-misclick actions. Avoid putting game elements in dialogs at all (everything should be on the main page; players can scroll).

| Method | Signature | Use |
|---|---|---|
| `showMessage` | `showMessage(msg: string, type: 'info' \| 'error' \| 'only_to_log'): void` | Banner at the top of the viewer's screen that fades after a few seconds. |
| `showMoveUnauthorized` | `showMoveUnauthorized(): void` | Standard "move not authorized now" error banner. |
| `confirmation` | `confirmation(message: string): Promise<boolean>` | Yes/No. Resolves `true` when confirmed. |
| `info` | `info(message: string, title: string): Promise<void>` | Info pop-up. Discouraged; prefer `showMessage`. |
| `multipleChoice` | `multipleChoice(text: string, choices: { [value: number]: string }): Promise<string \| null>` | Small list of options given as a map `value => text to display` (an array also fits that type, its indexes being the values). Resolves with the **key** of the selected choice, as a string, or `null` if closed (confirmed against `bga-framework.d.ts`). Convert with `Number(...)` when you need the numeric value. |
| `generic` | `generic(title: string, content: string, params?: GenericDialogParams): Promise<void>` | Custom HTML dialog; resolves when hidden or destroyed. |

`showMessage` types:

| `type` | Result |
|---|---|
| `'info'` | Informative message on white. |
| `'error'` | Red error message, also added to the log. |
| `'only_to_log'` | Added to the log only, no banner. |
| any other string `xxx` | Transparent background; style it with a `.head_xxx` CSS rule (e.g. `.head_warning { background-color: #e6c66e; }`). From the prose docs: `bga-framework.d.ts` types `type` as only the three values above, so a custom type needs a cast in TypeScript. |

`generic` `params` (all optional):

| Key | Default | Meaning |
|---|---|---|
| `id` | auto-generated | Unique dialog id. |
| `maxWidth` | none | Max width in px. |
| `beforeShow` | none | `(dialog: PopinDialog) => void`, called after the content is in the DOM and before display. Attach listeners here; `dialog.destroy()` closes it. |
| `hideCloseIcon` | `false` | Hide the top-right X. You must then provide your own close control. |
| `closeOnOverlayClick` | `true` | Close when clicking outside. Forced off when `hideCloseIcon` is `true`. |

The helper destroys the dialog automatically when it is hidden. All dialog functions are promise-based: put follow-up work in `.then()` / after `await` and do nothing else after the call.

```js
// client-side validation
if (this.isOwnBoard(event)) {
    this.bga.dialogs.showMessage(_('This is your own board!'), 'error');
    return;
}

// confirmation
this.bga.dialogs.confirmation(_('Are you sure you want to bake a pie?')).then(ok => {
    if (ok) this.bga.actions.performAction('actBakePie');
});
return;

// custom dialog
await this.bga.dialogs.generic(_('Discard pile'), `
    <p>${_('Cards discarded so far')}</p>
    <button type="button" id="dlg-ok" class="bgabutton bgabutton_blue">${_('OK')}</button>`, {
    beforeShow: dialog => document.getElementById('dlg-ok').addEventListener('click', () => dialog.destroy()),
});
```

### Scoring dialog (`tableWindow` notification)

Entirely driven from PHP; nothing to code on the client. Send a notification named `tableWindow` with an empty log and these args:

| Arg | Meaning |
|---|---|
| `id` | Identifier. Currently unused: you cannot fetch the resulting div by this id in JS. |
| `title` | Dialog title (`clienttranslate(...)`). |
| `table` | 2-D array, rows of cells. A cell is a plain string, or `['str' => clienttranslate('... ${x}'), 'args' => [...]]`, optionally with `'type' => 'header'`. Use `'str' => '${player_name}'` with a `player_name` arg to get coloured names. |
| `header` | Optional content shown above the table (string or `str`/`args` template). Its HTML is parsed and player names get coloured. |
| `footer` | Optional content below the table. No name colouring. |
| `closing` | Optional label; adds a close button at the bottom. |

```php
$this->bga->notify->all('tableWindow', '', [
    'id' => 'finalScoring',
    'title' => clienttranslate('Final scoring'),
    'table' => $table,
    'closing' => clienttranslate('Close'),
]);
```

Translatable strings must be `clienttranslate()` at the top level or inside a recursive `str`/`args` template. Concatenating HTML with `clienttranslate()` (`'<div>'.clienttranslate('The end').'</div>'`) breaks translation.

For an animated end-of-game sheet, see `bga-score-sheet` in [frontend-libs.md](frontend-libs.md).

**Legacy:** `this.showMessage`, `this.confirmationDialog(msg, yesCb, noCb)`, `this.infoDialog`, `this.multipleChoiceDialog(msg, choices, cb)` (callback-based; move the callback into `.then()`), and hand-built `new ebg.popindialog()`.

## 13. Images (`images`)

Every image at the **root** of `img/` is preloaded for every player at page load. Images in sub-folders of `img/` are not. Tune this in `setup`:

| Method | Signature | Notes |
|---|---|---|
| `dontPreloadImage` | `dontPreloadImage(image_file_name: string)` | Skip one root image. |
| `dontPreloadImages` | `dontPreloadImages(image_file_names: string[])` | Skip several. |
| `preloadImage` | `preloadImage(image_file_name: string)` | Preload one image that is not in the root (sub-folder path). |
| `preloadImages` | `preloadImages(image_file_names: string[])` | Preload several. |
| `getImgUrl` | `getImgUrl(filename?: string): string` | Full URL of an image (sub-folders allowed). With no argument, returns the URL up to and including `img/`. Usually you reference images from CSS and do not need this. |

```js
// player-colour boards: only load the ones in play
const used = Object.values(gamedatas.players).map(p => `board-${p.color}.webp`);
this.bga.images.dontPreloadImages(ALL_BOARDS.filter(f => !used.includes(f)));
if (gamedatas.expansionActive) {
    this.bga.images.preloadImages(['expansion/board.webp', 'expansion/cards.webp']);
}
const url = this.bga.images.getImgUrl('expansion/board.webp');
```

Check what was preloaded in the Studio debug menu: Preloaded assets, Images.

**Legacy:** `g_gamethemeurl + 'img/cards.jpg'` for URLs, `this.dontPreloadImage('x.png')`, `this.ensureSpecificGameImageLoading([...])`.

## 14. Sounds (`sounds`)

Each sound id is a file name without extension; the docs for this API say both `<id>.mp3` and `<id>.ogg` should exist in `sounds/`. Root-level sounds are preloaded for everyone; sub-folder sounds are not.

| Method | Signature | Notes |
|---|---|---|
| `play` | `this.bga.sounds.play(id: string): void` | Play a sound by id. |
| `dontPreloadSounds` | `dontPreloadSounds(sound_file_names: string[])` | Skip preloading. Names without extension; both formats are handled. |
| `preloadSounds` | `preloadSounds(sound_file_names: string[])` | Preload sub-folder sounds, e.g. `['expansion/extramove']`. |
| `load` | `load(id: string, fileName: string): void` | Declared in `bga-framework.d.ts` but **deprecated**: loads a sound from the `img` folder. Move sounds to the `sounds` folder (autoloaded) and drop the call. |
| `disableNextMoveSound` | `this.bga.gameui.disableNextMoveSound(): void` | Suppress the standard "move" sound for the next move only; call it in the notification handler that plays your own sound. |

```js
async notif_attack(args) {
    this.bga.gameui.disableNextMoveSound();
    this.bga.sounds.play('claw');
    await this.animateAttack(args);
}
```

**Legacy:** `playSound('id')` global, `<audio>` tags declared in the `.tpl`.

## 15. 3D view (`display3D`)

Applies a CSS 3D transform to one or more elements, with programmatic or mouse control. The community wiki page is identical to the official one.

### Init and elements

| Method | Signature | Notes |
|---|---|---|
| `init3d` | `init3d(settings?: Display3DInitSettings): void` | Start the 3D view. Without `elements`, the default game area elements are used. |
| `setElements` | `setElements(elements: HTMLElement[]): void` | Replace the transformed element list. |
| `addElements` | `addElements(elements: HTMLElement[]): void` | Append to it. |

`Display3DInitSettings`:

| Key | Type | Meaning |
|---|---|---|
| `elements` | `HTMLElement[]` | Elements to transform. |
| `showControls` | `boolean` (default `true` according to the doc comment in `bga-framework.d.ts`; pass `false` explicitly to hide them) | Show the legacy 3D control buttons. |
| `view` | object | Initial values and limits, all optional: `xAxis`/`minXAxis`/`maxXAxis` (X rotation), `zAxis`/`minZAxis`/`maxZAxis` (Z rotation), `xPos`/`minXPos`/`maxXPos`, `yPos`/`minYPos`/`maxYPos`, `zoom`/`minZoom`/`maxZoom`. |
| `draggable` | `boolean \| number \| Display3DDraggableSettings` | Mouse dragging; a number is a shared multiplier. |
| `zoomByWheel` | `boolean \| number \| Display3DZoomByWheelSettings` | Wheel zoom; a number is the multiplier. |

### Changing the view

| Method | Signature | Effect |
|---|---|---|
| `change3d` | `change3d(xaxis, xpos, ypos, zaxis, scale): void` | Relative change of X rotation, X position, Y position, Z rotation, zoom (in that order). |
| `resetView` | `resetView(): void` | Back to neutral, respecting limits. |
| `rotate` | `rotate(x: number, y: number): void` | Relative rotation: `x` affects the X axis, `y` affects the **Z** axis. |
| `slide` | `slide(x: number, y: number): void` | Relative translation. |
| `zoom` | `zoom(inc: number): void` | Relative zoom change. |
| `setZoom` | `setZoom(value: number): void` | Absolute zoom. |

### Mouse controls

| Method | Signature | Notes |
|---|---|---|
| `setDraggable` | `setDraggable(enabled?: boolean \| number \| Display3DDraggableSettings, settings?: number \| Display3DDraggableSettings): void` | **Right-button** drag rotates, **middle-button** drag slides. Settings object: `enabled` (default `true` in object form), `multiplier` (shared), `rotationMultiplier` (default `0.1`), `slideMultiplier` (default `1`). |
| `setZoomByWheel` | `setZoomByWheel(enabled?: boolean \| number \| Display3DZoomByWheelSettings, settings?: number \| Display3DZoomByWheelSettings): void` | Settings object: `enabled` (default `true`), `multiplier` (default `0.1`), `zoomMultiplier` (alias of `multiplier`). |

### Limits

One setter per limit, each `(value?: number | null): void`; `null` removes the limit:
`setMinXAxis`, `setMaxXAxis`, `setMinZAxis`, `setMaxZAxis`, `setMinXPos`, `setMaxXPos`, `setMinYPos`, `setMaxYPos`, `setMinZoom`, `setMaxZoom`.

```js
this.bga.display3D.init3d({
    elements: [document.getElementById('board-wrapper')],
    view: { xAxis: 40, zAxis: 0, zoom: 1, minZoom: 0.5, maxZoom: 3 },
    draggable: true,
    zoomByWheel: { multiplier: 0.1 },
});
this.bga.display3D.rotate(5, 0);
this.bga.display3D.setMaxZoom(null);
```

Mouse controls rely on right and middle buttons, so they do not help touch users; give them buttons that call `rotate` / `slide` / `zoom`.

## 16. Table options and user preferences

### `tableOptions`

| Method | Returns |
|---|---|
| `this.bga.tableOptions.get(optionId)` | Numeric value of a table (game) option. **Throws** if the option does not exist. |
| `isTurnBased()` | `true` for a turn-based table. |
| `isRealTime()` | `true` for a real-time table. |
| `getGameVersion()` | Numeric game version recorded when the page loaded. |
| `getGameLanguage()` | Index of the selected language from the game infos; `null` if the table has no language option. |

### `userPreferences`

| Member | Signature | Notes |
|---|---|---|
| `get` | `get(prefId: number): number` | Current value (what is selected in the top-right menu combo). |
| `set` | `set(prefId: number, value: number): void` | Change it programmatically; same effect as the player changing it. |
| `onChange` | property: `onChange?: (prefId: number, value: number) => void` | Assign a callback to react to changes. Set it in the constructor. |
| `toggleVisibility` | `toggleVisibility(prefId: number, visible?: boolean): void` | Show/hide a preference in the menu (for dependent preferences). |

```js
constructor(bga) {
    this.bga = bga;
    this.bga.userPreferences.onChange = (prefId, prefValue) => this.onUserPreferenceChanged(prefId, prefValue);
}

onUserPreferenceChanged(prefId, prefValue) {
    switch (prefId) {
        case 101: // "Confirm moves": hide the dependent "countdown" preference when off
            this.bga.userPreferences.toggleVisibility(102, prefValue != 2);
            break;
        case 103: // background choice, consumed by CSS via body[data-background]
            document.body.dataset.background = `${prefValue}`;
            break;
    }
}
```

Preferences themselves are declared in `gamepreferences.json` (server side; ids 100+ in the examples). `bga-framework.d.ts` types preference ids and values as `number` (signatures above confirmed against it). The docs' examples still compare with loose equality (`== 1`), which is harmless.

**Legacy:** `this.prefs[100].value`, `this.getGameUserPreference(id)`, `this.setGameUserPreference`, overriding `onGameUserPreferenceChanged`.

## 17. Interface utilities (`gameui`)

### Tooltips

Tooltips are awkward on touch devices: never put essential information only in a tooltip.

| Method | Signature | Notes |
|---|---|---|
| `addTooltip` | `addTooltip(nodeId: string, helpStringTranslated: string, actionStringTranslated: string, delay?: number): void` | Text tooltip. First string answers "what is this?", second "what happens on click?". Both are required; pass `''` for the unused one. Wrap text in `_()`. |
| `addTooltipHtml` | `addTooltipHtml(nodeId: string, html: string, delay?: number): void` | Rich HTML tooltip (e.g. enlarged card). |
| `addTooltipToClass` | `addTooltipToClass(cssClass: string, helpStringTranslated: string, actionStringTranslated: string, delay?: number): void` | Same text tooltip on every node with the class. |
| `addTooltipHtmlToClass` | `addTooltipHtmlToClass(cssClass: string, html: string, delay?: number): void` | HTML tooltip on every node with the class. |
| `removeTooltip` | `removeTooltip(nodeId: string): void` | Remove by node id. |
| `tooltips` | `this.bga.gameui.tooltips[id].open(id)` | Force the tooltip attached to node `id` to open (e.g. on click). (From the prose docs; `tooltips` is not declared in `bga-framework.d.ts`. The five methods above are, with these exact signatures; default `delay` is 400 ms.) |

Gotchas: tooltips are static and attached to **existing** nodes; the `...ToClass` variants need every target node to exist **and have an id**. To update a tooltip's content, call the add method again. `delay` is mainly used to set `0` for important tooltips.

### Animation flags and timing

| Member | Meaning |
|---|---|
| `this.bga.gameui.bgaAnimationsActive()` | `boolean`: false in fast-replay (instantaneous) mode or when the browser tab is hidden. Custom animations must check it and jump to the end state when false. `bga-animations` is wired to it at manager creation. |
| `this.bga.gameui.instantaneousMode` | `true` while a replay is fast-forwarding. **Tagged deprecated in `bga-framework.d.ts`: use `bgaAnimationsActive()` instead.** ("Replay from move 20" replays moves 0 to 19 in instantaneous mode, then continues normally.) |
| `this.bga.gameui.wait(delay)` | Promise resolved after `delay` ms, immediately if animations are inactive. |

For actual animations use the `bga-animations` library. The older `this.bga.gameui.slideToObject()` family is mentioned as still handling instantaneous mode, but it is not documented in the current pages and is incompatible with CSS zoom (see `bga-zoom`). It is nevertheless declared (not deprecated) on `GameGui` in `bga-framework.d.ts`: `placeOnObject`, `placeOnObjectPos`, `attachToNewParent`, `slideToObject`, `slideToObjectPos`, `slideTemporaryObject`, `slideToObjectAndDestroy`, `fadeOutAndDestroy`, `rotateTo`, `rotateInstantTo`, plus `bgaPlayDojoAnimation(anim): Promise<any>`, `displayScoring(anchor_id, color, score, duration?, offset_x?, offset_y?)` and `showBubble(anchor_id, text, delay?, duration?, custom_class?)`. Signatures: [api-signatures.md](api-signatures.md) section B14.

### Resize callback and locking

| Member | Signature | Notes |
|---|---|---|
| `onScreenWidthChange` | `this.bga.gameui.onScreenWidthChange = () => this.myResize()` | Assign a callback fired on window resize **and once at load**. Declared in `bga-framework.d.ts` as an overridable method `onScreenWidthChange(): void`. |
| `checkLock` | `this.bga.gameui.checkLock(nomessage?: boolean): boolean` | Advanced: lets you test the interface lock (set during a locked server call and while notifications are processed) for interactions that do not call the server. Shows an error unless `nomessage` is true. Normally `actions.checkAction` is enough. (From the prose docs; not declared in `bga-framework.d.ts`.) |
| `getBoundingClientRectIgnoreZoom` | `this.bga.gameui.getBoundingClientRectIgnoreZoom(obj: ElementOrId): DOMRect` | Bounding rect of an element (or element id) ignoring the zoom factor applied by the interface autoscale. Location on `gameui` confirmed against `bga-framework.d.ts`. |

Also on `gameui` (documented in their own sections): `disablePlayerPanel`, `enablePlayerPanel`, `enableAllPlayerPanels`, `updatePlayerOrdering`, `disableNextMoveSound`, `notifqueue`, `format_string_recursive`.

## 18. Translations and client-side text formatting

- Wrap every user-visible client string in **`_()`**: `_('original English string')`.
- Parameters: `_('You can pick ${p} cards').replace('${p}', '2')` (or use APIs that take `args`, such as `setTitle`, banners).
- **Never** put `\n`, `\t` or similar escapes in a translatable JS string: it breaks the translation bundle and disables *all* JS translations for the game. Use HTML markup for layout.
- To avoid HTML inside translatable strings, use Markdown-like delimiters and `bga_format`:

```
bga_format(translated: string, replacements: { [delimiter: string]: string | ((text: string) => string) }): string
```

A string value wraps the delimited text in `<span class="value">`; a function receives the inner text and returns the replacement. Good delimiters are `*` and `_`.

```js
bga_format(_('You receive a *special* _tile_'), {
    '*': t => `<b>${t}</b>`,
    '_': 'tile-name',
});
// => You receive a <b>special</b> <span class="tile-name">tile</span>
```

The text passed to `bga_format` must still go through `_()`.

## 19. Replay / archive / tutorial globals

Listed by the docs under a "Deprecated globals" heading, with no stated replacement, and still used in official snippets. In `bga-framework.d.ts` these three are declared **without** any deprecation tag (`g_replayFrom: number | undefined`, `g_archive_mode: boolean`, `g_tutorialwritten: Object | undefined`); the only global tagged deprecated there is `g_gamethemeurl` (use `this.bga.images.getImgUrl()`).

| Global | Meaning |
|---|---|
| `g_replayFrom` | Replay move number during an in-game replay ("replay from this move"). Undefined otherwise: test with `typeof g_replayFrom != 'undefined'`. |
| `g_archive_mode` | `true` when viewing a finished game's archive. |
| `g_tutorialwritten` | An object when in tutorial mode (an archive annotated to teach the game), else undefined. |

Do not show intrusive pop-ups in archive mode (`if (!g_archive_mode) { ...showMessage... }`).

## 20. Client-side unit testing (Vitest + jsdom)

Runs your JS/TS locally with no Studio table: check what DOM appears, how notifications change it, which action a click sends.

### Setup

```
npm install --save-dev vitest@^5 jsdom@^29
```

`package.json` scripts (keep existing build/watch entries):

```json
"test:frontend": "vitest run",
"test:frontend:watch": "vitest"
```

`vitest.config.mjs` in the project root (the `.mjs` extension makes it an ES module without touching the rest of the project):

```js
import { defineConfig } from 'vitest/config';

export default defineConfig({
    test: {
        environment: 'jsdom',
        include: ['src/tests/**/*.test.{js,ts}'],
        setupFiles: ['./src/tests/setup.js'],
        restoreMocks: true,
        unstubGlobals: true,
    },
});
```

`src/tests/setup.js` (always JavaScript, even in TS projects). It must stub `importEsmLib` because `Game.js` awaits library imports at module load:

```js
import { afterEach, vi } from 'vitest';

vi.stubGlobal('importEsmLib', async (name) => {
    if (name === 'bga-animations') return {};
    throw new Error(`Unexpected BGA library import: ${name}`);
});

afterEach(() => {
    document.body.replaceChildren();
    vi.useRealTimers();
});
```

Notes:

- `restoreMocks` restores spied methods and `unstubGlobals` removes `vi.stubGlobal` replacements before the next test. A global needed *during* a test must therefore be stubbed in that test's `beforeEach`, not only in the setup file.
- Add one branch per library your module imports; if you use `importDojoLibs`, stub it the same way (not shown in the docs, same principle).
- Commit `package.json` and `package-lock.json` (`npm ci` reproduces versions). Keep `node_modules`, `.vitest`, `coverage` out of Git and out of SFTP uploads: add them to `.gitignore` and to the `.vscode/sftp.json` ignore list. Tests do not need to be uploaded to Studio.

### Making code importable

- **JS project:** state classes declared inside `Game.js` need a named export at the end of the file: `export { PlayDisc };`. Import with `import { PlayDisc } from '../../modules/js/Game.js';`.
- **TS project:** import the **source** (`import { PlayDisc } from '../ts/States/PlayDisc';`), not the Rollup output, so tests do not depend on a prior build.

### Test pattern

```js
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { PlayDisc } from '../../modules/js/Game.js';

describe('PlayDisc.updatePossibleMoves', () => {
    let state;
    beforeEach(() => {
        document.body.innerHTML = '<div id="board"></div>';
        for (let y = 1; y <= 8; y++) for (let x = 1; x <= 8; x++) {
            document.getElementById('board').insertAdjacentHTML('beforeend',
                `<div id="square_${x}_${y}" class="square"></div>`);
        }
        state = Object.create(PlayDisc.prototype);   // real methods, constructor skipped
    });

    it('replaces previous highlights', () => {
        state.updatePossibleMoves([{ x: 3, y: 5 }]);
        state.updatePossibleMoves([{ x: 6, y: 4 }]);
        const ids = Array.from(document.querySelectorAll('.square.selectable'), s => s.id).sort();
        expect(ids).toEqual(['square_6_4']);
    });
});
```

`Object.create(Class.prototype)` is enough for methods that only touch the DOM. For methods using instance fields, set those fields or construct the object with small fakes.

Substituting the framework:

| Need | Technique |
|---|---|
| Assert an action call | `bga.actions.performAction = vi.fn().mockResolvedValue({})`, then assert name and args. |
| Globals such as `_` | `vi.stubGlobal('_', s => s)` in `beforeEach`. |
| Existing methods | `vi.spyOn(obj, 'method')`. |
| Timers | `vi.useFakeTimers()` and advance explicitly; `await` async handlers before asserting. |
| A whole imported module | Vitest module mocking (`vi.mock`). Keep ES imports; no CommonJS conversion needed. |

Build fresh fake dependency objects in `beforeEach` so state does not leak between tests.

Running:

```
npm run test:frontend
npm run test:frontend -- src/tests/PlayDisc.test.js
npm run test:frontend -- -t "replaces previous highlights"
npm run test:frontend:watch
```

### Type checking tests (TS projects)

Vitest executes TypeScript without type-checking it. Add `tsconfig.test.json`:

```json
{
    "extends": "./tsconfig.json",
    "compilerOptions": { "noEmit": true, "rootDir": ".", "skipLibCheck": true },
    "include": ["*.d.ts", "src/ts/**/*.ts", "src/tests/**/*.ts"],
    "exclude": ["node_modules"]
}
```

and the script `"test:types": "tsc -p tsconfig.test.json"`. Keep `src/tests/` out of the production `tsconfig.json` include (the skeleton only includes `src/ts/`).

Good first tests: a notification updates a counter; a click sends the expected action; a state adds the right buttons; leaving a state removes its highlights; a regression test for each front-end bug fixed.

## 21. Legacy to modern cheat sheet

"Legacy" names appear in old games and wiki pages. Provenance: the dialog, notification, template, viewport, Stock and animation rows are stated by the sources read for this file. The other legacy names here and in the per-section "Legacy" notes (`ajaxcall`, `bgaPerformAction`, positional `addActionButton`, `this.player_id`, `this.isSpectator`, `this.scoreCtrl`, `this.prefs`, `g_gamethemeurl`, `playSound`, `ensureSpecificGameImageLoading`, `ebg.popindialog`) are **not** in those sources; they are given from general knowledge of older BGA code purely as recognition aids. Do not write new code against them and verify before relying on their exact form.

Update after checking `bga-framework.d.ts` (2026-12-21): these legacy names **are declared**, each tagged deprecated with the replacement shown in the table: `ajaxcall`, `bgaPerformAction`, positional `addActionButton`, `isSpectator`, `scoreCtrl`, `g_gamethemeurl`, `ensureSpecificGameImageLoading`, `getGameUserPreference` / `setGameUserPreference`, `confirmationDialog`, `multipleChoiceDialog`, `showMessage`, `checkAction`, `checkPossibleActions`, `setClientState`, `restoreServerGameState`, `isCurrentPlayerActive`, `getActivePlayerId`, `bgaSetupPromiseNotifications`, `format_string_recursive`. `player_id` and `ebg.popindialog` (class `PopinDialog`: `create`, `destroy`, `replaceCloseCallback`, `hideCloseIcon`, `setTitle`, `setMaxWidth`, `setContent`, `show`, `hide`) are declared and not deprecated. **Not declared at all:** `this.prefs`, `playSound`, `infoDialog`, `format_block`, `onGameUserPreferenceChanged`, `notifqueue`. Exact legacy signatures: [api-signatures.md](api-signatures.md) section B14.

| Legacy | Modern |
|---|---|
| `<game>.js` with Dojo `define`/`declare` | `modules/js/Game.js`, `export class Game`, `constructor(bga)` |
| `<game>_<game>.tpl` + `<game>.view.php` | HTML built in `setup` and inserted into `this.bga.gameArea.getElement()` |
| `var jstpl_x = '...'` + `this.format_block` + `dojo.place` | Template literals + `insertAdjacentHTML` |
| Dojo `define` dependency list (`"ebg/counter"`, `"ebg/stock"`) | `await importDojoLibs([...])`, `await globalThis.importEsmLib(name, '1.x')` |
| `this.bgaPerformAction(...)`, `this.ajaxcall(...)` | `this.bga.actions.performAction(...)` |
| `this.checkAction`, `this.checkPossibleActions` | `this.bga.actions.checkAction`, `this.bga.actions.checkPossibleActions` |
| `this.addActionButton(...)` | `this.bga.statusBar.addActionButton(label, fn, params)` |
| `this.bgaSetupPromiseNotifications()` | `this.bga.notifications.setupPromiseNotifications()` |
| `this.notifqueue.setSynchronous(...)` | `this.bga.gameui.notifqueue.setSynchronous(...)` |
| `this.confirmationDialog(msg, cb)` | `this.bga.dialogs.confirmation(msg).then(...)` |
| `this.infoDialog`, `this.multipleChoiceDialog` | `this.bga.dialogs.info`, `this.bga.dialogs.multipleChoice` (promise-based) |
| `this.showMessage` | `this.bga.dialogs.showMessage` |
| `this.addTooltip*` | `this.bga.gameui.addTooltip*` |
| `this.isCurrentPlayerActive()`, `this.player_id` | `this.bga.players.isCurrentPlayerActive()`, `this.bga.players.getCurrentPlayerId()` |
| `this.setClientState`, `this.restoreServerGameState` | `this.bga.states.setClientState`, `this.bga.states.restoreServerGameState` |
| `g_gamethemeurl + 'img/x.png'` | `this.bga.images.getImgUrl('x.png')` |
| `this.default_viewport = "width=740"` | `game_interface_width` in `gameinfos.jsonc` |
| Stock (`ebg/stock`) | `bga-cards` |
| Dojo slide animations (`slideToObject`, `placeOnObject`) | `bga-animations` |

## 22. Unclear / verify list

Settled (confirmed against `bga-framework.d.ts`, 2026-12-21; full index in [api-signatures.md](api-signatures.md) Part B):

- **`setIgnoreNotificationCheck`**: "Ignore notification if predicate is true". **true = ignore.**
- **`multipleChoice` resolved value**: `multipleChoice(text: string, choices: { [value: number]: string }): Promise<string | null>` resolves with "the key of the selected choice, or null if closed". For an array of labels the key is the index (as a string), which reconciles the signature with the official example.
- **`getPlayer`** exists: `getPlayer(playerId: number): P | undefined`, deprecated in favour of `getPlayerById`. `getActivePlayer(): P | null`, `getCurrentPlayer(): P | undefined`.
- **Log-format hook**: `bgaFormatText(log: string, args: any): { log: string; args: any; }` (see 9e); `format_string_recursive` is deprecated as an override point.
- **Args shape by style**: `GameGui.onEnteringState(stateName: string, args: { args: {[key: string]: any} | null })` wraps the PHP args in `args.args`; `onUpdateActionButtons(stateName, args: {[key: string]: any} | null)` gets them directly; state-class hooks are typed `(args: TArgs, isCurrentPlayerActive: boolean)` and the instance also has an auto-filled `args?: TArgs` property, i.e. the args directly, no wrapper.
- **`getBoundingClientRectIgnoreZoom(obj: ElementOrId): DOMRect`** is a method of `GameGui`, so `this.bga.gameui.getBoundingClientRectIgnoreZoom(...)`.
- **Globals**: `g_replayFrom`, `g_archive_mode`, `g_tutorialwritten` carry no deprecation tag in the d.ts; only `g_gamethemeurl` is deprecated.
- **User preference types**: ids and values are `number`.

Still open:

- **`setClientState` example** in the docs writes the placeholder as `{$card_number}`; this looks like a typo for `${card_number}`.
- **Sounds formats.** The JS sounds page says each sound needs both `.ogg` and `.mp3`; the assets page only says files "should use the MP3 or OGG format". Shipping both is the safe choice. (The deprecated `sounds.load` doc comment in the d.ts also says "there should be a .ogg and a .mp3".)
- **`handlers` default** for `setupPromiseNotifications` is described as "this" (the game object) in a code comment but is missing from the documented default params list (the d.ts lists `handlers?: Object[]` and likewise gives no default for it).
- **`notifqueue`**: the `GameNotifQueue` class is declared in the d.ts but no `notifqueue` property is declared on `GameGui`; `this.bga.gameui.notifqueue` comes from the prose docs only.
- **Not declared in the d.ts** (prose docs only; test before use): `gameui.checkLock`, `gameui.updatePlayerOrdering`, `gameui.tooltips`, `bga_format`, `gameui.GameModule`, custom `showMessage` types, and the "throws for an unknown option" behaviour of `tableOptions.get`.
- **Doc example typos** to be aware of when copying: `gamedatas.clans.include` (should be `includes`), a missing comma after `classes:` in an `addActionButton` example, and `prefValue` vs `pref_value` in the `toggleVisibility` example.

## Sources

- https://doc.studio.boardgamearena.com/framework-documentation/front-end/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/actions/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/dialogs/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/display-3d/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/game-area/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/gameui/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/images/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/notifications/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/player-panels/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/players/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/sounds/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/states/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/status-bar/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/table-options/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/user-preferences/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/unit-testing/
- https://en.doc.boardgamearena.com/3D (community wiki, same content as the official 3D page)
- https://en.doc.boardgamearena.com/Game_layout:_view_and_template:_yourgamename.view.php_and_yourgamename_yourgamename.tpl (community wiki, deprecated/legacy)
- https://en.doc.boardgamearena.com/Using_Typescript_and_Scss (community wiki, for the `gameui.GameModule` console note)
- https://en.doc.boardgamearena.com/Your_game_mobile_version (community wiki, for `getBoundingClientRectIgnoreZoom`)
