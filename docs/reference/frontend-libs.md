# Front-end component libraries

Reference for every client library the BGA framework offers. Based on the official docs (doc.studio.boardgamearena.com) plus the community wiki for the deprecated Stock component.

**Exact signatures: see [frontend-libs-api.md](frontend-libs-api.md).** That file is the complete API of the seven ESM libraries (`bga-*`): every class, constructor, settings field with default, method and callback, derived from the `.d.ts` files (bga-animations 1.0.3, bga-cards 1.0.15, bga-dice 1.3.0, bga-zoom 1.0.3, bga-autofit 1.0.2, bga-score-sheet 1.0.1, bga-jump-to 1.0.1). This file is the overview: which library to choose, how the pieces fit, gotchas, and the UMD components. For the ESM libraries the sections below were first written from the official overview pages and then corrected against the `.d.ts`; the "Version noted" in each section is the one the overview page mentioned. Do not guess method names: look them up in the API file.

Companion files: [frontend-game-interface.md](frontend-game-interface.md), [frontend-art-css-mobile.md](frontend-art-css-mobile.md).

## Table of contents

1. [Choosing a library](#1-choosing-a-library)
2. [Loading libraries](#2-loading-libraries)
3. [bga-animations](#3-bga-animations)
4. [bga-cards](#4-bga-cards)
5. [bga-dice](#5-bga-dice)
6. [bga-zoom](#6-bga-zoom)
7. [bga-autofit](#7-bga-autofit)
8. [bga-score-sheet](#8-bga-score-sheet)
9. [bga-jump-to](#9-bga-jump-to)
10. [Counter (`ebg/counter`)](#10-counter-ebgcounter)
11. [Zone (`ebg/zone`)](#11-zone-ebgzone)
12. [Scrollmap (`ebg/scrollmap`)](#12-scrollmap-ebgscrollmap)
13. [ExpandableSection (`ebg/expandablesection`)](#13-expandablesection-ebgexpandablesection)
14. [Draggable (`ebg/draggable`)](#14-draggable-ebgdraggable)
15. [Stock (`ebg/stock`), deprecated](#15-stock-ebgstock-deprecated)
16. [Doing without a card component ("anti-stock")](#16-doing-without-a-card-component-anti-stock)
17. [Unclear / verify list](#17-unclear--verify-list)
18. [Sources](#sources)

---

## 1. Choosing a library

| Need | Use | Kind | Depends on |
|---|---|---|---|
| Move/slide elements, floating score numbers | `bga-animations` | ESM | none |
| Cards: hands, lines, decks, slots, flips | `bga-cards` | ESM | `bga-animations` |
| Dice: display, roll, move, select | `bga-dice` | ESM | `bga-animations` |
| Zoom buttons + auto-fit a wide table | `bga-zoom` | ESM | none |
| Shrink translated text to fit a fixed box | `bga-autofit` | ESM | none |
| Animated end-of-game score table | `bga-score-sheet` | ESM | none |
| Shortcuts to jump between many boards | `bga-jump-to` | ESM | none |
| Animated numeric value in a span | Counter | UMD, auto-loaded | none |
| Pile/arrange same-size tokens in a fixed area | Zone | UMD | none |
| Unbounded board that scrolls and pans | Scrollmap | UMD | none |
| Collapsible section | ExpandableSection | UMD | none |
| Drag and drop | Prefer native Pointer Events; Draggable is old | UMD | none |
| Cards in an old game | Stock (deprecated, do not use in new games) | UMD | none |

For a new game: `bga-animations` + `bga-cards` (and `bga-dice` if needed) + Counter cover most needs. Add `bga-zoom` when the table is wider than a phone; add `bga-autofit` when cards carry translated text.

## 2. Loading libraries

Load at the very top of `modules/js/Game.js` (before any class), using top-level `await`. Instantiate inside `setup`, after the HTML the component attaches to exists.

### ESM libs

```js
/** @type {typeof globalThis.BgaAnimations} */
const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
/** @type {typeof globalThis.BgaCards} */
const BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');
```

- `globalThis.importEsmLib(name, versionRange)` returns the module namespace. All libs use semver; `'1.x'` gets fixes without breaking changes.
- For typing, download each library's **Definition file (d.ts)** to the **project root** (for `bga-cards` and `bga-dice` also `bga-animations.d.ts`). URL pattern: `https://x.boardgamearena.net/data/game-libs/<lib>/1.x/dist/<lib>.d.ts`. API docs: `.../<lib>/1.x/docs/index.html`. Demo: `.../<lib>/1.x/demo/index.html` (read its source in browser dev tools for working examples).
- Namespaces: `BgaAnimations`, `BgaCards`, `BgaDice`, `BgaZoom`, `BgaAutofit`, `BgaScoreSheet`, `BgaJumpTo`.

TypeScript projects put the imports in `src/ts/libs.ts` and re-export:

```ts
const BgaAnimations: typeof globalThis.BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
const BgaCards: typeof globalThis.BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');
export { BgaAnimations, BgaCards };
// Game.ts:  import { BgaAnimations, BgaCards } from "./libs";
// field typing:  public animationManager: InstanceType<typeof BgaAnimations.Manager>;
```

### UMD (Dojo) libs

```js
const [Scrollmap, Zone] = await importDojoLibs(['ebg/scrollmap', 'ebg/zone']);
```

- Returns constructors in the order requested. Use them directly (`new Zone()`) or through the global namespace the load also populates (`new ebg.zone()`), which is the form the docs' examples use.
- `ebg/counter` is always loaded by the framework: `new ebg.counter()` works without importing.

| Library | Module path |
|---|---|
| Counter | `ebg/counter` (auto-loaded) |
| Draggable | `ebg/draggable` |
| ExpandableSection | `ebg/expandablesection` |
| Scrollmap | `ebg/scrollmap` |
| Zone | `ebg/zone` |
| Stock (deprecated) | `ebg/stock` |

**Legacy:** these used to be listed in the Dojo `define([...])` dependency array of `<game>.js`.

---

## 3. bga-animations

Promise-based animations built on `Element.animate`. Unlike the old Dojo slide helpers it copes with scaled and rotated containers (and with CSS zoom), and fits `async` notification handlers. Current version noted: 1.0.2.

- d.ts: https://x.boardgamearena.net/data/game-libs/bga-animations/1.x/dist/bga-animations.d.ts
- Example game: Reversi.

### Create the manager (once, in `setup`)

```js
this.animationManager = new BgaAnimations.Manager({
    animationsActive: () => this.bga.gameui.bgaAnimationsActive(),
});
```

| Manager setting | Meaning |
|---|---|
| `animationsActive` | Function (or boolean) telling whether animations should play. Binding it to `bgaAnimationsActive()` makes every animation resolve instantly during fast replay or when the tab is hidden. |
| `duration` | Default duration in ms (default 500). |
| `easing` | CSS easing (default `'ease-in-out'`). |
| `fromPlaceholder` | `'on'`, `'shrink'` (default) or `'off'`: space left behind at the start position. |
| `toPlaceholder` | `'on'`, `'grow'` (default) or `'off'`: space reserved at the destination. |

Each of these can also be overridden per animation, in the settings object of the animation call.

Create exactly one manager and share it with `bga-cards` / `bga-dice` managers.

### Main methods

| Method | Signature | Effect |
|---|---|---|
| `slideAndAttach` | `(element, toElement, settings?, insertBefore?)` | Slides the element to the destination and re-parents it there. Settings include `duration` and `bump` (scale bump mid-slide, default 1.2). |
| `swap` | `(elements, settings?)` | Swaps two elements. |
| `slideToScreenCenterAndAttach` | `(element, toElement, settings?, insertBefore?)` | Via the screen centre, then to the destination. |
| `slideToElementAndAttach` | `(element, overElement, toElement, settings?, insertBefore?)` | Via an intermediate element. |
| `slideIn` / `fadeIn` | `(element, fromElement?, settings?)` | Animates the arrival of an element that is **already attached at its destination**. Also `slideInFromDelta(element, { x, y }, settings?)`. |
| `slideOutAndDestroy` / `fadeOutAndDestroy` | `(element, toElement?, settings?)` | Animates an element away (to `toElement` when given) and removes it. |
| `displayScoring` | `(toElement, score, color, settings?)` | Floating number over the element, prefixed `+` or `-`. |
| `displayMessage` / `displayBubble` | `(toElement, message, color, settings?)` / `(toElement, message, settings?)` | Floating text / speech bubble over an element. |
| `playParallel` / `playSequentially` / `playInterval` | `(animations[])`, `(animations[])`, `(animations[], interval?)` | Compose animations; each item is a function returning a Promise. |

All return a Promise. Full list (including `sequenceAnimationsAttach`, floating elements, `parallelAnimations` settings and the low-level `manager.base` helpers) in [frontend-libs-api.md](frontend-libs-api.md#2-bga-animations).

```js
async notif_moveMeeple(args) {
    const meeple = document.getElementById(`player-meeple-${args.playerNo}`);
    await this.animationManager.slideAndAttach(meeple, document.getElementById(`table-slot-${args.slot}`));
}
async notif_scoreMeeple(args) {
    const meeple = document.getElementById(`player-meeple-${args.playerNo}`);
    await this.animationManager.displayScoring(meeple, args.score, this.bga.players.getPlayerByNo(args.playerNo).color);
}
```

### Gotchas

- Style animated elements with **class selectors**, not id or parent-based selectors. Animations usually clone the element (new id) and change its DOM parent mid-flight. Symptoms of getting this wrong: `slideOutAndDestroy` makes the element just vanish; `slideAndAttach` makes it jump to the destination.
- Do not animate absolutely positioned elements directly. Animate between **containers**; the containers may be absolutely positioned.

**Prefer it** for all movement in a new game. Legacy equivalents: `this.slideToObject`, `this.placeOnObject`, `dojo.fx`, `bgaPlayDojoAnimation`.

---

## 4. bga-cards

Displays cards in "stocks" and animates moves between stocks, flips and rotations. Requires `bga-animations`. Version noted: 1.0.14. Replaces the deprecated Stock.

- d.ts: https://x.boardgamearena.net/data/game-libs/bga-cards/1.x/dist/bga-cards.d.ts (download with `bga-animations.d.ts`)
- Example games: Frenchtarot (JS), Verso (TS), and the Hearts tutorial.

### Manager

```js
this.cardsManager = new BgaCards.Manager({
    animationManager: this.animationManager,   // reuse the existing one
    type: 'mygame-card',
    cardWidth: 100,                            // px, required by the type
    cardHeight: 140,                           // px, required by the type
    getId: card => card.id,
    isCardVisible: card => Boolean(card.type), // or () => true when always face up
    setupFrontDiv: (card, div) => {
        div.dataset.type = card.type;
        div.dataset.typeArg = card.type_arg;
        this.bga.gameui.addTooltipHtml(div.id, this.getCardTooltip(card));
    },
    setupBackDiv: (card, div) => { /* style the back */ },
});
```

| Manager setting (main ones) | Meaning |
|---|---|
| `animationManager` | **Required.** The shared `BgaAnimations.Manager`. |
| `cardWidth`, `cardHeight` | **Required.** Card size in px. |
| `type` | Name for this kind of card (default `` `${yourgamename}-card` ``). The card div gets it as a class; the sides get `${type}-front` / `${type}-back`. |
| `getId` | `(card) => id`. Must be stable and unique. Default `card.id`. |
| `setupDiv` | `(card, div) => void`. Classes/dataset on the main div, shared by both sides. |
| `setupFrontDiv` | `(card, div) => void`. Decorate the front face: sprite position, text, tooltip. |
| `setupBackDiv` | `(card, div) => void`. Decorate the back face. Needed for flip animations. |
| `isCardVisible` | `(card) => boolean`. Which face is up. Default: `card.type` is truthy. The docs recommend writing your own. |

Also on the manager: `cardBorderRadius`, `getCardRotation`, `fakeCardGenerator`, `cardClickEventFilter`, the selection styles (`selectableCardStyle`, `unselectableCardStyle`, `selectedCardStyle`, `lastPlayedCardStyle`, and three slot styles) and `autoPlace`. `sort`, `counter` and the `autoPlace` predicate are **stock** settings; `emptyHandMessage` is a `HandStock` setting. See [frontend-libs-api.md](frontend-libs-api.md#3-bga-cards).

### Stocks

A stock is a container bound to a manager and a DOM element. The classes are: `LineStock`, `HandStock`, `SlotStock`, `GridStock`, `Deck`, `DiscardDeck`, `AllVisibleDeck`, `ScrollableStock`, `ManualPositionStock` and `VoidStock` (settings and methods of each in the API file). `HandStock`, `SlotStock`, `GridStock`, `Deck`, `AllVisibleDeck` and `ScrollableStock` require a settings object as third argument. Simplest usage, with `LineStock`:

```js
this.tableStock = new BgaCards.LineStock(this.cardsManager, document.getElementById('table-cards'));
this.tableStock.addCards(gamedatas.table);   // [{ id: 1, type: 3, type_arg: 2, location: 'table', location_arg: 0 }, ...]

async notif_revealNewCards(args) {
    await this.tableStock.addCards(args.newCards);
}
```

| Stock method (most used) | Notes |
|---|---|
| `addCards(cards, settings?, shift?)` | Async (returns a Promise). Accepts an array, and since 1.0.14 also an object keyed by id. Adding a card that is in another stock of the same manager moves it with an animation. `shift`: ms between cards, or `true` to chain. |
| `addCard(card, settings?)` | Single card. Settings include `fromStock`, `fromElement`, `initialSide` / `finalSide`, `index`, plus slide settings (`duration`, `bump`); slot stocks add `slot`. |
| `removeCards(cards, settings?)` | Async. `settings` can include `fadeOut: true` and `slideTo: HTMLElement` to animate the departure. |
| `removeCard(card, settings?)` / `removeAll(settings?)` | Same settings. |
| `setSelectionMode(mode, selectableCards?)` | **Synchronous.** `'none'`, `'single'` or `'multiple'`. |
| `setSelectableCards(cards?)` | **Synchronous.** Restricts which cards can be selected (all when omitted). |
| `getSelection()`, `getCards()` | Selected cards / all cards. |
| `onSelectionChange`, `onCardClick` | Callback properties: `(selection, lastChange) => void`, `(card) => void`. |

Card data shape: whatever your server sends, as long as `getId` works. The docs' examples use the PHP Deck component's shape (`id`, `type`, `type_arg`, `location`, `location_arg`).

### Card images

The library does not position sprites for you. Do it in `setupFrontDiv`, either inline:

```js
setupFrontDiv: (card, div) => {
    // sprite with 15 columns and 4 rows; value 2..14, suit 1..4
    div.style.backgroundPositionX = `calc(100% / 14 * (${card.type_arg} - 2))`; // 14 = columns - 1
    div.style.backgroundPositionY = `calc(100% / 3 * (${card.type} - 1))`;      // 3 = rows - 1
},
```

or by setting `data-*` attributes and positioning in CSS (cleaner; see the sprite recipes in [frontend-art-css-mobile.md](frontend-art-css-mobile.md)).

### Gotchas

- **Async vs sync.** `addCards` / `removeCards` return promises; `setSelectableCards` does not. If `setup` adds cards and `onEnteringState` immediately marks them selectable, the selection may be applied before the cards exist. Either `await` the adds, or defer the selection call (`setTimeout`) as the docs suggest.
- Chain or `await` consecutive add/remove calls; do not fire them back to back.
- **VoidStock** (a destination that swallows cards, e.g. an opponent's hidden hand) still lacks some animations (shrink, fadeOut) as of 1.0.7. Equivalent without it:

```js
await this.handStock.removeCards(cards, {
    fadeOut: true,
    slideTo: document.getElementById(`otherhand_${playerNo}`),
});
```

- Create only one animation manager; pass the existing one.

**Prefer it** for any card-like rectangular component in a new game (cards, tiles in rows, hidden hands, decks with counts).

---

## 5. bga-dice

Displays dice, animates rolls and moves between stocks. Requires `bga-animations`. Version noted: 1.3.0 (adds generated faces, image sheets, per-die appearance, optional WebGL; `rollDice` now returns a promise resolved when all rolls finish). 1.1.0 added D8/D10/D12/D20.

- d.ts: https://x.boardgamearena.net/data/game-libs/bga-dice/1.x/dist/bga-dice.d.ts (download with `bga-animations.d.ts`)

Concepts: a **manager** defines shape and look; a **stock** is a container. Share a manager between stocks to move dice between them. Use a separate manager, with its own `type`, per face count or size. Dice within one stock may differ in colour, labels and artwork.

### Manager settings

| Setting | Default | Meaning |
|---|---|---|
| `animationManager` | required | Shared `BgaAnimations.Manager`. |
| `type` | `` `${yourgamename}-dice` `` | CSS class and element id prefix. Unique per manager. |
| `faces` | `6` | 4, 6, 8, 10, 12 or 20. |
| `size` | `50` | Die size in px (exposed to CSS as `--size`). |
| `borderRadius` | `5` for D6, else `0` | Corner radius, in percent. |
| `appearance` | unset | Fixed appearance object, or `(die) => appearance` per die. |
| `renderer` | `'css'` | `'css'` or `'webgl'`, for all stocks of this manager. |
| `getId` | `die => die.id` | Override when your data uses another field, e.g. `die => die.die_id`. |
| `getDieFace` | `die => die.face` | Override, e.g. `die => die.result`. |
| `setupDieDiv` | none | `(die, element)`: classes/data for the whole die (pre-1.3 CSS styling). |
| `setupFaceDiv` | none | `(die, element, face)`: called once per face at creation (pre-1.3 CSS styling). |

Die data: each die needs a stable `id` and a `face` from 1 to the face count: `[{ id: 1, face: 2 }, { id: 2, face: 4 }]`.

### Appearance types

| `appearance.type` | Works for | Options |
|---|---|---|
| `'dots'` | D6 only | `color` (background, default white), `dotColor` (default black). WebGL renders recessed pips. |
| `'numbers'` | every face count | `color`, `fontColor`, `fontFamily`, `fontWeight`, `fontSize` (px at the configured `size`; default adapts to the shape), `values` (one finite number per face, may repeat or be negative). Default: bold black sans-serif on white. On a D4, three labels are drawn per face so the result reads at the top vertex. |
| `'image'` | every face count | see below |

Image appearance options:

| Option | Default | Meaning |
|---|---|---|
| `image` | required | URL, or `(die) => url`. |
| `rows` | `1` | Total rows in the sheet. |
| `columns` | face count | Total tiles across the sheet. |
| `row` | `0` | Row index from the top (0-based), or `(die) => index`. |
| `column` | `0` | Starting column (0-based), or an **array** with one column per face, or a callback returning either. |

Faces are 1-based, sheet indexes 0-based: with `column: 6`, face 1 uses tile 6 and face 6 uses tile 11. `rows`/`columns` must be positive integers and all selected indexes must be inside the sheet. Simplest sheet: a horizontal strip of equally sized faces 1..N (six 50x50 faces = 300x50).

```js
this.diceManager = new BgaDice.Manager({
    animationManager: this.animationManager,
    type: 'player-dice',
    appearance: { type: 'dots', color: '#173869', dotColor: 'white' },
    renderer: 'webgl',
});
// labels 1..9 then 0 on a D10
//   faces: 10, appearance: { type: 'numbers', values: [1, 2, 3, 4, 5, 6, 7, 8, 9, 0] }
// sheet with two colour rows and regular/special halves
//   appearance: { type: 'image', image: this.bga.images.getImgUrl('dice.webp'), rows: 2, columns: 12,
//                 row: die => die.color === 'blue' ? 1 : 0, column: die => die.special ? 6 : 0 }
// reorder / repeat symbols
//   appearance: { type: 'image', image: url, columns: 3, column: [2, 0, 1, 0, 1, 2] }
// per-die appearance
//   appearance: die => die.style === 'numbers'
//       ? { type: 'numbers', color: die.color, fontColor: 'white' }
//       : { type: 'dots', color: die.color, dotColor: 'white' }
```

Appearance callbacks run on creation, on updates and on rolls. Every notification must therefore carry the fields the callbacks read (or merge the new result into the existing die object first).

### Stocks

| Class | Use | Settings / constructor |
|---|---|---|
| `LineStock` | Centered wrapping row, 8 px gap by default. | `new BgaDice.LineStock(manager, element, { direction, center, wrap, gap })`, e.g. `{ gap: '12px', wrap: 'nowrap' }`. |
| `SlotStock` | Fixed positions. | Settings `slotsIds` (required) plus optional `mapDieToSlot` callback, or give `slot` when adding a die. |
| `ManualPositionStock` | Custom layouts. | Fourth constructor argument is an `updateDisplay` function called after additions and removals. |
| `VoidStock` | A sink such as a bag: dice are removed after sliding there (default behaviour; pass `remove: false` to `addDie` to keep the die). | `new BgaDice.VoidStock(manager, element)`: no settings argument. |

Common stock setting: `autoPlace: die => boolean` (see `placeDie`), `dieClickEventFilter: 'all'` (receive clicks on non-selectable dice too).

### Stock and manager methods

| Member | Signature / usage | Notes |
|---|---|---|
| `stock.addDice(dice)` | array or object keyed by id; awaitable | Adding a die that is in another stock of the same manager moves it there. |
| `stock.rollDice(dice, settings?)` | `Promise` | Pass the same ids with new `face` values. The server decides the result; the lib only animates. |
| `stock.rollDie(die, settings?)` | `Promise` | Single die, same settings. |
| `stock.removeDie(die, settings?)` / `removeDice(dice, settings?)` / `removeAll(settings?)` | return `void` (not awaitable) | When dice leave play. Settings: `slideTo`, `fadeOut`. `manager.removeDie(die, settings?)` returns a Promise. |
| `stock.getDice()` | returns die objects | The data last stored for each die. |
| `stock.setSelectionMode(mode, selectableDice?)` | `'none'` (default), `'single'`, `'multiple'` | Second argument restricts which dice are eligible. |
| `stock.getSelection()` | returns selected dice | |
| `stock.onSelectionChange` | property: `(selection, lastChange) => void` | Assign a callback. |
| `stock.onDieClick` | property: `(die) => void` | By default fires only for selectable dice; see `dieClickEventFilter`. |
| `manager.placeDie(die)` | `Promise<boolean>` | Adds the die to the first stock whose `autoPlace` predicate accepts it. |
| `manager.updateDieInformations(die, updateData?)` | pass the complete die | Replaces the stored data (what `getDice()` returns) and refreshes artwork without rolling. A roll alone updates only the display. |
| `manager.setRenderer(renderer)` | `Promise<boolean>` | Switch `'css'` / `'webgl'` for existing and future dice. |

Roll settings:

| Key | Values |
|---|---|
| `effect` | `'rollOutPauseAndBack'` (default: roll out, pause, return; the pause and return add two thirds of the duration on top), `'rollIn'` (from outside the stock), `'toss'` (throw and bounce), `'spin'` (spin and settle near the start), `'turn'` (turn from current face to new one), `'none'` (instant). |
| `duration` | ms, default `1000`. A number, or `[min, max]` for a random duration per die. |

When the animation manager reports animations inactive, results update immediately.

```js
// setup
this.dieStock = new BgaDice.LineStock(this.diceManager, document.getElementById('dice-stock'));
this.dieStock.addDice(gamedatas.dice);
this.keptDice = new BgaDice.LineStock(this.diceManager, document.getElementById('kept-dice'), { gap: '12px', wrap: 'nowrap' });
this.dieStock.setSelectionMode('multiple');
this.dieStock.onSelectionChange = selection => { this.selectedDieIds = selection.map(die => die.id); };

// notifications
async notif_rollDice(args) {
    await this.dieStock.rollDice(args.rolledDice, { effect: 'toss', duration: [800, 1200] });
}
async notif_keepDice(args) {
    await this.keptDice.addDice(args.keptDice);
}
```

### Renderers

- CSS is the default and supports all three appearance types.
- `renderer: 'webgl'` loads `bga-dice-webgl.js` on demand from the same directory as the main bundle (handled by BGA's loader).
- WebGL draws faces from `appearance` only; it cannot reproduce arbitrary HTML/CSS put inside faces by `setupFaceDiv`.
- `setRenderer` resolves `true` on success; `false` if WebGL was requested without an `appearance`, if initialisation fails, or if a newer request supersedes it.
- Automatic fallback to CSS when WebGL is unavailable, the context is lost, or an image fails to load. Retry with `setRenderer('webgl')`.
- Cross-origin images need permissive anonymous CORS headers for WebGL; a strip can work as a CSS background and still fail in WebGL.
- A hidden stock can finish setup before its dice have dimensions; WebGL draws the latest faces once they are measurable.

### Pre-1.3 styling (plain CSS, still supported)

Omit `appearance` and `renderer`. Elements and hooks:

| Hook | Meaning |
|---|---|
| `.bga-dice_die-face` | Class on each face element. Scope with the manager `type` class: `.my-d6 .bga-dice_die-face`. |
| `.${type}-face-${number}` | Class added per face, e.g. `.my-d6-face-3`. |
| `--size` | CSS variable holding the manager `size` in px. |
| `--bga-dice-face-center` | CSS variable for vertically centring content on triangular faces (`line-height: calc(2 * var(--bga-dice-face-center))`). |

```css
.my-d6 .bga-dice_die-face { background-image: url('img/mydice.png'); }   /* 300x50 strip */
.my-d6-face-1 { background-position-x: 0; }
.my-d6-face-2 { background-position-x: -50px; }
/* ... -100px, -150px, -200px ... */
.my-d6-face-6 { background-position-x: -250px; }
```

**Prefer it** for any die. Use `appearance` (1.3+) for new code.

---

## 6. bga-zoom

Adds zoom in/out controls to an element, remembers the player's choice, and can auto-zoom out at load so a required width fits. Version noted: 1.0.2 (1.0.1 added light/dark theme handling).

- d.ts: https://x.boardgamearena.net/data/game-libs/bga-zoom/1.x/dist/bga-zoom.d.ts
- Example game: Azul: Queen's Garden.

```js
const BgaZoom = await globalThis.importEsmLib('bga-zoom', '1.x');
const LOCAL_STORAGE_ZOOM_KEY = 'mygamename-zoom';

// in setup
new BgaZoom.Manager({
    element: document.getElementById('full-table'),
    zoomControls: { color: 'black' },
    localStorageZoomKey: LOCAL_STORAGE_ZOOM_KEY,
    autoZoom: { expectedWidth: 1600, minZoomLevel: 0.25 },
});
```

| Manager setting (documented) | Meaning |
|---|---|
| `element` | The element to scale (wrap your whole table in it). |
| `zoomControls` | Options for the +/- buttons; `color` shown (`'black'`). |
| `localStorageZoomKey` | localStorage key so the preferred zoom persists on the device. Use a game-specific key such as `'<yourgamename>-zoom'`. |
| `autoZoom.expectedWidth` | Width in px that should fit; the lib adjusts the zoom whenever the window width changes so that it does. |
| `autoZoom.minZoomLevel` | Lower bound for the automatic zoom. |
| `defaultZoom`, `zoomLevels` | Initial zoom (ignored when one is stored) and the steps used by the buttons (default `[0.25, 0.375, 0.5, 0.625, 0.75, 0.875, 1]`). |
| `onZoomChange`, `onDimensionsChange` | Callbacks `(zoom) => void`. Debounce the second one. |

`zoomControls` also accepts `visible`, `position` (`'top-start'` / `'top-end'`), a `[lightThemeColor, darkThemeColor]` array for `color`, and custom button hooks. The manager exposes `zoom`, `zoomLevels`, `setZoom`, `setZoomLevels`, `zoomIn`, `zoomOut`, `setZoomControlsColor`, `manualHeightUpdate`. Details in [frontend-libs-api.md](frontend-libs-api.md#5-bga-zoom).

Gotchas:

- Scaling uses CSS `zoom`. **Old Dojo animations are incompatible with it**; `bga-animations` (and the libs built on it) works.
- If you use this lib to handle narrow screens yourself, consider `game_interface_width.autoscale: false` in `gameinfos.jsonc` so the framework does not scale a second time (see [frontend-art-css-mobile.md](frontend-art-css-mobile.md)).

**Prefer it** when the natural table width is larger than typical screens, or players benefit from zooming in on detail.

---

## 7. bga-autofit

Shrinks text so it fits a fixed-size box; main use is translated text over card art. Version noted: 1.0.1.

- d.ts: https://x.boardgamearena.net/data/game-libs/bga-autofit/1.x/dist/bga-autofit.d.ts

```js
const BgaAutofit = await globalThis.importEsmLib('bga-autofit', '1.x');

// at the END of setup, exactly once:
BgaAutofit.init();
```

```html
<div class="card-text bga-autofit">${_(card.text)}</div>
```

- The only API is `BgaAutofit.init(settings?)`; optional settings are `scaleStep` (default 0.05), `minScale` (default 0.1) and `rootElement`. Mark elements with the class **`bga-autofit`**; the element must have a fixed size from your CSS.
- A MutationObserver picks up `bga-autofit` elements added later (cards created in notifications), so call `init()` **only once**.
- Since 1.0.1 it re-applies when a hidden element becomes visible.

**Prefer it** whenever translated text sits in a box sized by artwork.

---

## 8. bga-score-sheet

Animated end-of-game score sheet (rows of scoring categories, a column per player). Version noted: 1.0.0.

- d.ts: https://x.boardgamearena.net/data/game-libs/bga-score-sheet/1.x/dist/bga-score-sheet.d.ts

### Constructor

`new BgaScoreSheet.ScoreSheet(element, settings)`: `element` is an empty div from your template.

| Setting | Meaning |
|---|---|
| `animationsActive` | `() => boolean`; bind to `this.bga.gameui.bgaAnimationsActive()` to skip animation in fast replay. |
| `players` | Player map **keyed by player id** (pass `gamedatas.players`). |
| `entries` | Array of rows, see below. |
| `scores` | Initial scores (optional; the type is `PlayerScores \| undefined`, so in TypeScript pass `undefined` rather than `null`). Pass the final scores when the page is loaded after the game ended so they show at once; when unset the sheet starts hidden. |
| `direction` | `'vertical'` (default: a column per player) or `'horizontal'` (a row per player). |
| `skipButton` | `{ label, classes? }`: a Skip button shown while the reveal animation runs. |
| `left`, `top` | Margins where the table starts, to line up with a background image. |
| `onScoreDisplayed` | `(property, playerId, score) => void`, called as each cell is revealed (use it to bump the panel score when the `total` row appears). |
| `playerNameWidth`, `playerNameHeight` | Size of the player-name header cells (px). |
| `entryLabelWidth`, `entryLabelHeight` | Size of the row-label cells (px). |
| `classes` | Extra class(es) on the sheet (e.g. a background). |

Entry object:

| Key | Meaning |
|---|---|
| `property` | Key of this row in each player's score object. |
| `label` | Translated row label. |
| `labelClasses` | Class(es) for the label cell. |
| `scoresClasses` | Class(es) for the score cells of this row. |
| `title` | Tooltip for the row (e.g. when the label is part of a background picture). |
| `width`, `height` | Per-row size overrides (`width` for horizontal direction, `height` for vertical). |

### Methods

`await scoreSheet.setScores(scores, { startBy, order, duration })`: reveals the scores with animation and makes a hidden sheet visible. `scores` is keyed by **player id**, each value an object keyed by entry `property`. `startBy` is a **player id** to start the reveal with (optional). `order` is `'per-player'` (default), `'per-line'` or `'per-full-line'`; `duration` is ms per cell (default 800).

Also: `setScore(playerId, property, score)` (one cell), `skipAnimations()`, `setVisible(visible?)`.

```js
// end of setup
this.scoreSheet = new BgaScoreSheet.ScoreSheet(document.getElementById('score-sheet'), {
    animationsActive: () => this.bga.gameui.bgaAnimationsActive(),
    playerNameWidth: 80, playerNameHeight: 30,
    entryLabelWidth: 120, entryLabelHeight: 20,
    players: gamedatas.players,
    entries: [
        { property: 'cards', label: _('Cards') },
        { property: 'bonus', label: _('Bonus') },
        { property: 'total', label: _('Total'), scoresClasses: 'total', width: 80, height: 40 },
    ],
    scores: gamedatas.endScores,           // null until the game is over
    onScoreDisplayed: (property, playerId, score) => {
        if (property === 'total') {
            const playerNo = this.bga.players.getPlayerNoById(playerId);
            this.bga.playerPanels.getScoreCounterByNo(playerNo).setValue(Number(score));
        }
    },
});

async notif_endScores(args) {
    const playerNo = this.bga.players.getCurrentPlayerNo();           // null for spectators
    await this.scoreSheet.setScores(args.endScores, {
        startBy: playerNo === null ? undefined : this.bga.players.getPlayerIdByNo(playerNo),
    });
}
```

Server side: send `endScores` as `[playerId => ['cards' => 18, 'bonus' => 4, 'total' => 22], ...]` in a notification from the final-scoring state, and also return it from `getAllDatas` (or `null` while the game is running) so a reload after the end shows the sheet.

Gotcha: this library works in **player ids** while the rest of the modern framework prefers player numbers; convert at the boundary.

**Prefer it** over a `tableWindow` scoring dialog when you want an in-page, animated final scoring.

---

## 9. bga-jump-to

A foldable list of shortcuts that scroll to the different boards (main board, each player's area). Version noted: 1.0.0.

- d.ts: https://x.boardgamearena.net/data/game-libs/bga-jump-to/1.x/dist/bga-jump-to.d.ts
- Example games: Akropolis, Knarr, Path of Civilization.

```js
const BgaJumpTo = await globalThis.importEsmLib('bga-jump-to', '1.x');
const LOCAL_STORAGE_JUMP_TO_FOLDED_KEY = 'mygamename-folded';

// in setup
const entries = [
    new BgaJumpTo.Entry(_('Main board'), 'table-center', {
        color: '#224757',
        backgroundImage: `url('${this.bga.images.getImgUrl('board.jpg')}')`,
    }),
    ...BgaJumpTo.BgaPlayerEntries(this.bga, {
        entryTarget: playerId => `player-table-${this.bga.players.getPlayerNoById(playerId)}`,
    }),
];
new BgaJumpTo.Manager({ localStorageFoldedKey: LOCAL_STORAGE_JUMP_TO_FOLDED_KEY, entries });
```

| API (documented) | Meaning |
|---|---|
| `new BgaJumpTo.Entry(label, target, { color, backgroundImage })` | One shortcut: translated label, the element (or its id) to scroll to, visual options (also `backgroundSize`, `backgroundPosition`, `backgroundRepeat`, `classes`, `id`, `html`). |
| `BgaJumpTo.BgaPlayerEntries(bga, { entryTarget, entrySettings, playerOrder })` | Builds one entry per player. `entryTarget(playerId, player)` receives a **player id** and returns the target element or its id (default `` `player-table-${playerId}` ``). `entrySettings(playerId, player)` is merged over the defaults (player colour + avatar). |
| `new BgaJumpTo.Manager({ localStorageFoldedKey, entries, defaultFolded, element })` | Creates the widget; the key stores folded/unfolded state on the device. `element` defaults to `#game_play_area_wrap`. Method: `jumpToggle(force?)`. |

**Use it only** when the game has many boards that do not fit on screen together. With few elements it just clutters the area.

---

## 10. Counter (`ebg/counter`)

A numeric value shown in a div/span with animated changes. The built-in panel score uses it. Always loaded: no import needed.

| Member | Signature | Notes |
|---|---|---|
| constructor | `new ebg.counter()` | |
| `create` | `create(target, settings?)` | `target` is an element id or a DOM element that already exists. |
| `getValue` | `getValue()` | Current value. |
| `setValue` | `setValue(value)` | Set without animation. |
| `toValue` | `toValue(value)` | Set with animation. |
| `incValue` | `incValue(by)` | Add `by` (may be negative) with animation. |
| `disable` | `disable()` | Displays `-` once. It does **not** freeze the counter: the next set shows a number again. |
| `speed` | property, default `100` | Animation duration; e.g. `counter.speed = 300` for slower. |

`create` settings:

| Key | Meaning |
|---|---|
| `value` | Initial value (`null` shows the disabled state). |
| `tableCounter` | Name of a PHP `TableCounter`: the display then updates automatically when the server changes it. |
| `playerCounter` + `playerId` | Name of a PHP `PlayerCounter` and the **player id** it belongs to: automatic updates. With a player number use `playerId: this.bga.players.getPlayerIdByNo(playerNo)`. |

```js
/** @type {Record<number, Counter>} playerNo => counter */
this.handCounters = {};
for (const player of Object.values(gamedatas.players)) {
    const playerNo = this.bga.players.getPlayerNoById(Number(player.id));
    this.bga.playerPanels.getElementByNo(playerNo).insertAdjacentHTML('beforeend',
        `<div class="hand-row"><span id="hand_size_p${playerNo}"></span></div>`);
    const counter = new ebg.counter();
    counter.create(`hand_size_p${playerNo}`, { value: player.handSize });
    this.handCounters[playerNo] = counter;
}
// later
this.handCounters[args.playerNo].incValue(-1);
this.bga.playerPanels.getScoreCounterByNo(args.playerNo).toValue(args.newScore);
```

**Prefer it** for every number that changes during play. With `tableCounter` / `playerCounter` bindings you do not need your own notification to keep it in sync.

---

## 11. Zone (`ebg/zone`)

Arranges same-size items inside a predefined area according to a pattern. Example games: Can't Stop (diagonal stacking), Niagara (custom positions).

```js
const [zone] = await importDojoLibs(['ebg/zone']);

// setup
this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `<div id="my_zone"></div>`);
this.myZone = new ebg.zone();
this.myZone.create(this.bga.gameui, 'my_zone', 30, 30);   // item width, item height
this.myZone.setPattern('diagonal');

// add an item: the element must already exist in the DOM
this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `<div id="token_7" class="token"></div>`);
this.myZone.placeInZone('token_7', 1);
```

Give the zone div a width (optionally height/position) in CSS. The zone width is static, so check small screens; for responsive layouts the docs point to a stock-style component instead.

| Member | Signature | Notes |
|---|---|---|
| constructor | `new ebg.zone()` | |
| `create` | `create(page, container_div_id, item_width, item_height)` | `page` is `this.bga.gameui`. Widths/heights are integers (px) of the items to arrange. |
| `setPattern` | `setPattern(mode)` | See patterns below. Call after `create`. |
| `placeInZone` | `placeInZone(object_id, weight?)` | `object_id` is the DOM id of an existing element. `weight` sorts items. |
| `removeFromZone` | `removeFromZone(object_id, destroy?, to?)` | `destroy`: boolean, delete the element afterwards. `to`: element the item slides to first. |
| `removeAll` | `removeAll()` | Removes **and destroys** all items. |
| `getItemNumber` | `getItemNumber()` | Count. |
| `getAllItems` | `getAllItems()` | Array of item ids. |
| `item_margin` | property, default `5` | Spacing/offset in px used by several patterns. |
| `itemIdToCoords` | property: `function(i, control_width)` returning `{ x, y, w, h }` | Required for the `'custom'` pattern; `i` is the item index. |

Patterns:

| Pattern | Behaviour |
|---|---|
| `'grid'` (default) | Rows left to right, wrapping when the width runs out. |
| `'diagonal'` | Each item offset down and right by `item_margin` px: stack illusion. Ignores available space. Smaller margin = thinner-looking stack. |
| `'verticalfit'` | Single column. If the zone height is smaller than needed, items overlap just enough to fit; with spare height the column is centred within the min-height. With no min/max height set, items pile up `item_margin` apart. |
| `'horizontalfit'` | Single row. Without an explicit width the zone takes its parent's width (items end up centred); with too little width the items overlap just enough to fit; no margin between items by default. |
| `'ellipticalfit'` | Items on a circle/ellipse at equal angles. Overflow starts a second concentric ring, in which items may overlap. |
| `'custom'` | Coordinates come from `itemIdToCoords`. |

```js
this.myZone.setPattern('custom');
this.myZone.itemIdToCoords = function (i, control_width) {
    const slots = [{ x: 1, y: 19 }, { x: 30, y: 38 }, { x: 42, y: 8 }, { x: 5, y: 58 }];
    const s = slots[i % slots.length];
    return { x: s.x, y: s.y, w: 60, h: 30 };
};
```

Constrain a zone at runtime through its element style, e.g. `document.getElementById('my_zone').style.maxWidth = '175px'`.

**Prefer it** for small piles of identical tokens on a board space. For anything card-like, or anything that must animate between containers, use `bga-cards` or plain CSS layout plus `bga-animations`.

---

## 12. Scrollmap (`ebg/scrollmap`)

An unbounded play surface inside a fixed viewport, with arrow-button scrolling and drag panning (tile-laying games). Example games: Carcassonne, Saboteur, Taluva. Some games use an improved community scrollmap ("BGA Code Sharing") instead of this basic one.

### Markup and CSS

```js
const [scrollmap] = await importDojoLibs(['ebg/scrollmap']);

// setup
this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
    <div id="map_container">
        <div id="map_scrollable"></div>
        <div id="map_surface"></div>
        <div id="map_scrollable_oversurface"></div>
        <div class="movetop"></div><div class="movedown"></div>
        <div class="moveleft"></div><div class="moveright"></div>
    </div>`);

this.scrollmap = new ebg.scrollmap();
this.scrollmap.create(
    document.getElementById('map_container'),
    document.getElementById('map_scrollable'),
    document.getElementById('map_surface'),
    document.getElementById('map_scrollable_oversurface'),
);
this.scrollmap.setupOnScreenArrows(150);   // px per click
```

```css
#map_container { position: relative; overflow: hidden; width: 100%; height: 400px; }
#map_scrollable, #map_scrollable_oversurface { position: absolute; }
#map_surface { position: absolute; top: 0; left: 0; width: 100%; height: 100%; cursor: move; }

.movetop, .moveleft, .moveright, .movedown {
    display: block; position: absolute; width: 32px; height: 32px;
    background-image: url('../../../img/common/arrows.png');
}
.movetop   { top: 0;    left: 50%; background-position: 0 32px; }
.moveleft  { top: 50%;  left: 0;   background-position: 32px 0; }
.moveright { top: 50%;  right: 0;  background-position: 0 0; }
.movedown  { bottom: 0; left: 50%; background-position: 32px 32px; }
```

Do not change the position or size of `map_surface`: it must fill the container exactly.

### Layers

| Layer | Position | Put here |
|---|---|---|
| `map_scrollable` | Under the pan surface | Non-interactive elements. Players can start a drag on top of them. |
| `map_surface` | Middle, same size as the container | Nothing. It catches the drag for panning. |
| `map_scrollable_oversurface` | Above the pan surface | Elements that must receive clicks. |

Both scrollable layers move together. Their origin (0,0) is the centre of the viewport. Trick: draw the element in `map_scrollable` and put an invisible click target above the surface when an interactive element must appear under a non-interactive one.

### API

| Member | Signature | Notes |
|---|---|---|
| constructor | `new ebg.scrollmap()` | |
| `create` | `create(container_div, undersurface_div, surface_div, onsurface_div)` | All four are **HTMLElements**. Must be called first. Also triggers an animated `scrollto(0,0)` (350 ms): wait for it before adjusting the position. |
| `setupOnScreenArrows` | `setupOnScreenArrows(stepPx)` | Wires the `.movetop/.movedown/.moveleft/.moveright` elements. Skip the call (and the divs) for no arrows, or keep only some directions. |
| `scroll` | `scroll(dx, dy [, duration [, delay]])` | Relative animated scroll. `duration` default 350, `delay` default 0. |
| `scrollto` | `scrollto(x, y [, duration [, delay]])` | Centre the view on a position relative to the origin. Same defaults. |
| `disableScrolling` | `disableScrolling()` | Disables scrolling and panning. |
| `enableScrolling` | `enableScrolling()` | Re-enables. |

### Recipes

- **Let drags pass between pieces** on the top layer:

```css
#map_scrollable_oversurface { pointer-events: none; }
#map_scrollable_oversurface > * { pointer-events: initial; }
```

  Without this, an oversurface that fully covers `map_surface` makes panning impossible.

- **Touch devices:** by default a finger drag scrolls the page instead of the map. Add `#map_container { touch-action: none; }`.
- **Enlarge button:** insert a footer link after the container and, on click, increase `map_container`'s height (e.g. by 300 px).
- **Zoom:** apply the same `transform: scale(z)` to **both** `map_scrollable` and `map_scrollable_oversurface`, clamping `z` (the docs' example uses 0.2 to 2). Layers must stay aligned, which makes zooming fiddly.

**Prefer it** only for genuinely unbounded boards. For a big but bounded board use normal layout plus `bga-zoom`.

---

## 13. ExpandableSection (`ebg/expandablesection`)

A collapsible block with a click-to-toggle arrow.

```js
const [expandablesection] = await importDojoLibs(['ebg/expandablesection']);

// setup
this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
    <div id="my_expandable">
        <a href="#" id="my_click_to_toggle" class="expandabletoggle expandablearrow">
            <div class="icon20"></div>
        </a>
        <div id="my_hidden_content" class="expandablecontent">${_('Hidden content')}</div>
    </div>`);

this.expanded = new ebg.expandablesection();
this.expanded.create(this.bga.gameui, 'my_expandable');
this.expanded.collapse();   // initial state
```

| Member | Signature | Notes |
|---|---|---|
| constructor | `new ebg.expandablesection()` | |
| `create` | `create(page, container_id)` | `page` is `this.bga.gameui`. |
| `expand` | `expand()` | Show. |
| `collapse` | `collapse()` | Hide. |
| `toggle` | `toggle()` | Switch. |

Required markup: a container with an id; inside it a toggle element with classes `expandabletoggle expandablearrow` (containing `<div class="icon20"></div>`) and a content element with class `expandablecontent`. Give the inner elements ids so the component can find them. Clicking the toggle already works without code; you normally only set the initial state. One `ebg.expandablesection` instance per section.

**Prefer it** for secondary information (player aid, discard pile detail) that should stay on the page but out of the way.

---

## 14. Draggable (`ebg/draggable`)

The framework's old drag-and-drop helper, written before browsers had usable native support. The official page itself recommends native APIs for new code.

```js
const [draggable] = await importDojoLibs(['ebg/draggable']);

const drag = new ebg.draggable();
drag.create(this.bga.gameui, targetDivId, targetDivId);

drag.onStartDragging = (item_id, left, top) => {};
drag.onDragging = (item_id, left, top, dx, dy) => { /* highlight the drop target under the item */ };
drag.onEndDragging = (item_id, left, top, bDragged) => {
    if (!bDragged) return;            // it was a click, not a drag
    /* resolve the drop target, move the item or snap it back */
};
```

| Member | Signature | Notes |
|---|---|---|
| constructor | `new ebg.draggable()` | |
| `create` | `create(page, item_id, handle_id)` | Shown as `create(this.bga.gameui, targetDivId, targetDivId)`: page, the element to drag, and (presumably) the drag handle. The parameter names are not documented. |
| `onStartDragging` | `(item_id, left, top) => void` | Assignable callback. |
| `onDragging` | `(item_id, left, top, dx, dy) => void` | Assignable callback, fired while moving. |
| `onEndDragging` | `(item_id, left, top, bDragged) => void` | `bDragged` is false when the pointer did not actually move. |

The component gives positions only; hit-testing drop targets and moving the item is your code (the docs' example moves items between Stock components and calls `resetItemsPosition()` to snap back).

**Prefer instead:**

| Approach | Notes |
|---|---|
| Pointer Events API | Works with mouse, touch and pen. Example: https://codepen.io/VictoriaLa/pen/MWOgYYZ ; game: Century. Recommended. |
| HTML Drag and Drop API | Example: https://codepen.io/VictoriaLa/pen/rNGXKxj ; game: Patchwork. Does **not** work in mobile browsers. |

And always offer a click-based alternative to dragging.

---

## 15. Stock (`ebg/stock`), deprecated

Officially deprecated in favour of `bga-cards`; documented here only so old code can be read and maintained. A Stock displays a set of same-size items in one or more lines inside a container, sorted by weight, with built-in selection and slide animations. It owns its item divs (ids look like `<containerId>_item_<itemId>`).

Types: `StockItem = { id: number, type: number }`, `StockItemType = { weight: number, image: string, image_position: number }`.

```js
const [stock] = await importDojoLibs(['ebg/stock']);

this.playerHand = new ebg.stock();
this.playerHand.create(this.bga.gameui, document.getElementById('myhand'), this.cardwidth, this.cardheight);
this.playerHand.image_items_per_row = 13;
for (let color = 1; color <= 4; color++) {
    for (let value = 2; value <= 14; value++) {
        const typeId = this.getCardUniqueId(color, value);
        this.playerHand.addItemType(typeId, typeId, this.bga.images.getImgUrl('cards.jpg'), typeId);
    }
}
this.playerHand.addToStockWithId(this.getCardUniqueId(2, 5), cardId);
this.playerHand.removeFromStockById(cardId);
```

### Creation

| Member | Signature | Notes |
|---|---|---|
| `create` | `create(page, container_div, item_width, item_height)` | `page` = `this.bga.gameui`. `container_div` is an **element**, not an id, and must exist. Width/height in px of one item. |
| `addItemType` | `addItemType(type: number, weight: number, image: string, image_position: number): void` | Must be called for every type before adding items. `type`: distinct positive integers. `weight`: sort key (equal weights = undefined, unstable order). `image`: sprite URL via `this.bga.images.getImgUrl(...)`. `image_position`: 0-based index of the tile in the sprite. |
| `image_items_per_row` | property | Number of columns in the sprite. Mandatory when the sprite has more than one row. |

### Adding and removing

| Member | Signature | Notes |
|---|---|---|
| `addToStock` | `addToStock(type, from?)` | Add an anonymous item. `from`: element (id) the item appears on and slides from. |
| `addToStockWithId` | `addToStockWithId(type, id, from?)` | Same with an item id (needed for selection and targeted removal). |
| `removeFromStock` | `removeFromStock(type, to?, noupdate?)` | Remove one item of a type. `to`: element id to slide to before disappearing. `noupdate: true` suppresses relayout; call `updateDisplay()` yourself after the batch. |
| `removeFromStockById` | `removeFromStockById(id, to?, noupdate?)` | Same by item id. |
| `removeAll` | `removeAll()` | |
| `removeAllTo` | `removeAllTo(to)` | Everything slides to `to` first. |

Never mix `addToStock` and `addToStockWithId` on the same stock. Removal methods do not expose their animation, so you cannot chain on completion.

### Getters

| Member | Returns |
|---|---|
| `getPresentTypeList()` | Object keyed by the type ids currently present (`{ 34: 1, 65: 1, 89: 1 }`). |
| `count()` | Number of items. |
| `getAllItems()` | Array of `{ type, id }`. |
| `getItemById(id)` | `{ type, id }`. |
| `getItemDivId(id)` | DOM id of the item's div. |
| `getItemWeightById(id)` | `number \| null`. |
| `getItemTypeById(id)` | Type of the item (used in the Draggable example; not in the wiki reference list). |
| `container_div` | The container element. |
| `control_name` | Id of the container element. |

### Selection

| Member | Signature | Notes |
|---|---|---|
| `setSelectionMode` | `setSelectionMode(mode)` | `0` none, `1` single (**default**), `2` multiple. |
| `setSelectionAppearance` | `setSelectionAppearance(type)` | `'border'` (default; width via the `apparenceBorderWidth` property, spelled like that), `'disappear'` (selected item fades out), `'class'` (adds `stockitem_selected`, or the class named by the `selectionClass` property). |
| `isSelected` | `isSelected(id)` | boolean |
| `selectItem` / `unselectItem` | `(id)` | |
| `unselectAll` | `unselectAll()` | |
| `selectItemsByType` / `unselectItemsByType` | `(type: number): void` | |
| `getSelectedItems` / `getUnselectedItems` | `()` | Arrays of `{ type, id }`. |
| `onChangeSelection` | callback `(control_name, item_id)` | Connect with `dojo.connect(stock, 'onChangeSelection', this, 'onMyHandler')`. `control_name` is the container id (lets one handler serve several stocks); `item_id` is the item toggled. |

Default selected style is `.stockitem_selected { border: 2px solid red !important; }`; override it in your CSS (also with `!important`).

### Layout

| Member | Meaning |
|---|---|
| `updateDisplay(from?)` | Full relayout; new items slide in from `from` when given. |
| `resetItemsPosition()` | Put manually moved items back (same as `updateDisplay()` with no argument). |
| `item_margin` | Gap between items, default 5 px. Must be 0 when using overlap. |
| `changeItemsWeight(newWeights)` | `{ typeId: weight, ... }`; re-sorts at once (e.g. toggle sort by suit / by value). |
| `centerItems` | Property; `true` centres items in the container. |
| `setOverlap(horizontal_percent, vertical_percent)` | Sets both overlap properties and relayouts. |
| `horizontal_overlap` | Percent of each item's width left visible under the next one (0 = no overlap, max 100). |
| `vertical_overlap` | Two modes: default shifts every second item vertically (Jaipur style); with `use_vertical_overlap_as_offset = false` it is a true vertical overlap percentage. |
| `autowidth` | Property; set `true` when the stock sits inline with other blocks, `false` to respect an explicit container width. |
| `resizeItems(width, height, background_width?, background_height?)` | Change item size (and optionally sprite size). |

Vertical overlapping column (wiki recipe): fix the container width to one card, `autowidth = false`, `use_vertical_overlap_as_offset = false`, `vertical_overlap = 20`, `horizontal_overlap = -1` (workaround needed to get z-index on overlapping items), `item_margin = 0`, then `updateDisplay()`.

### Appearance hooks

| Member | Meaning |
|---|---|
| `extraClasses` | Space-separated classes added to every item div (same for all items). |
| `onItemCreate` | `(card_div, card_type_id, card_id) => void`, called for each new item: add tooltips, inner HTML. |
| `onItemDelete` | `(card_div, card_type_id, card_id) => void`, called when an item div is removed. |
| `jstpl_stock_item` | Item HTML template. Default: `<div id="${id}" class="stockitem ${extra_classes}" style="top:${top}px;left:${left}px;width:${width}px;height:${height}px;${position};background-image:url('${image}');${additional_style}"></div>`. Override it (dropping the inline image/size) and add a type class in `onItemCreate` to drive the look entirely from your CSS; then call `addItemType(type, weight)` without image arguments. |

### Moving cards (wiki recipes)

| Situation | Steps |
|---|---|
| Card arrives from a non-stock place | `addToStockWithId(type, id, fromElementId)`. |
| Card moves stock A to stock B | First `B.addToStockWithId(type, id, 'A_item_' + id)` (source div must still exist), then `A.removeFromStockById(id)` **without** `to` (otherwise two animations). |
| Card leaves a stock for a non-stock place | Create a plain element, place it over the stock item, slide it to the destination, then `removeFromStockById(id)`. |

### Known issue

Stock positions sprites with negative percentage `background-position`. Safari sometimes renders items a fraction of a pixel narrower (notably when the interface is being scaled), which misaligns sprites. Workaround: add a class through `extraClasses` and give it an explicit `background-size` in units of the sprite grid, e.g. `background-size: 2800% 500%` for 28 columns by 5 rows.

---

## 16. Doing without a card component ("anti-stock")

A community recipe for full control: plain divs + CSS + your own handlers. Useful background even when using `bga-cards`, because the sprite and selection techniques are the same.

1. **Markup.** One div per card with an id and data attributes: `<div id="card_H_10" class="card" data-suit="H" data-rank="10"></div>`. Create with a template literal + `insertAdjacentHTML` (or `document.createElement`).
2. **Graphics in CSS.** Sprite on the base class; position per attribute. Size in `em` so the same card can be shown at different sizes by changing the parent's `font-size`:

```css
.card { background-image: url('img/cards.jpg'); background-size: 1500% auto;   /* 15 columns */
        width: 10em; height: 13.5em; border-radius: 5%; }
.card[data-rank="10"] { background-position-x: calc(100% / (15 - 1) * (10 - 2)); }  /* column index 8 */
.card[data-suit="H"]  { background-position-y: calc(100% / (4 - 1) * 1); }          /* row index 1 */
.hand .card { font-size: 2.4rem; display: inline-block; }
```

   Percent positions use `(count - 1)` as the divisor: `index * 100% / (columns - 1)`.
3. **Layout.** Any CSS you like on the container (`inline-block`, flex, grid, negative margins for overlap, transforms).
4. **Selection.** Toggle a class in a click listener and read it back:

```js
document.querySelectorAll('.card').forEach(node =>
    node.addEventListener('click', e => e.currentTarget.classList.toggle('selected')));
const ids = Array.from(document.querySelectorAll('.card.selected'), x => x.id);
```

5. **Animation** is the hard part: moving an element between parents needs temporary absolute positioning or a "phantom" clone on an overlay layer. In a modern project use `bga-animations` (`slideAndAttach`) instead of hand-rolling this.
6. **Theme switch** by changing one class on a parent (`.fancy_deck .card { background-image: ... }`).

---

## 17. Unclear / verify list

1. **ESM lib APIs: settled.** The full API from the `.d.ts` files is in [frontend-libs-api.md](frontend-libs-api.md). What stays unverified is runtime behaviour the `.d.ts` does not describe (members marked "undocumented" there, and the comment/name mismatches listed in its section 10).
2. **`bga-cards` stock class names: settled.** `LineStock`, `HandStock`, `SlotStock`, `GridStock`, `Deck`, `DiscardDeck`, `AllVisibleDeck`, `ScrollableStock`, `ManualPositionStock`, `VoidStock`.
3. **`bga-cards` default `isCardVisible`** is "`card.type` is truthy" (confirmed by the `.d.ts`), so a card whose `type` is `0`, empty or missing renders face down. Define it explicitly.
4. **`bga-dice` `getId` / `getDieFace` defaults: settled.** The `.d.ts` states `die.id` and `die.face`.
5. **`bga-dice` `onDieClick`: settled.** `(die) => void`.
6. **Draggable `create` parameters** are undocumented beyond one example call.
7. **Zone `create` first argument:** the official example passes `this.bga.gameui` and a container **id string**, while Stock and Scrollmap take **elements**. Follow each example exactly.
8. **Scrollmap `delay` parameter** is described in the docs as "animation duration; default 0", an obvious copy/paste slip for "delay before the animation starts".
9. **Scrollmap arrows image path** `../../../img/common/arrows.png` is a framework-relative URL from the old stylesheet location; confirm it still resolves from your CSS file.
10. **Stock `getItemTypeById`** is used in the Draggable example but missing from the Stock reference.
11. **The wiki page "Collection"** listed with the front-end sources is a **PHP** helper (`Bga\GameFramework\Helpers\Collection`), not a client library. Front-end relevance: a Collection or PHP array with non-consecutive integer keys is JSON-encoded as an **object**, not an array; the server should send `->values()` when the client expects an array. `bga-cards` (1.0.14+) and `bga-dice` (1.0.2+) accept keyed objects as well as arrays.

## Sources

- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-animations/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-autofit/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-cards/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-dice/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-jump-to/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-score-sheet/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-zoom/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/counter/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/draggable/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/expandablesection/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/scrollmap/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/zone/
- https://en.doc.boardgamearena.com/Stock (community wiki, deprecated component)
- https://en.doc.boardgamearena.com/Anti-Stock (community wiki)
- https://en.doc.boardgamearena.com/Collection (community wiki, PHP helper)
- https://en.doc.boardgamearena.com/Using_Typescript_and_Scss (community wiki, lib typing in TS)
- Library definition files `https://x.boardgamearena.net/data/game-libs/<lib>/1.x/dist/<lib>.d.ts` (read in full; see [frontend-libs-api.md](frontend-libs-api.md)). The `{demo,docs}/index.html` pages next to them were not read.
