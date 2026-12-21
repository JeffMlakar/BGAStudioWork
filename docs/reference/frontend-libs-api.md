# Front-end ESM libraries: exact API (from the `.d.ts` files)

Complete public API of BGA's seven ESM client libraries, derived from their TypeScript definition files. Use this file for exact names, signatures and defaults. Use [frontend-libs.md](frontend-libs.md) for when to choose each library, gotchas and the UMD/Dojo components.

**Derived from these definition files:**

| Library | Namespace | d.ts version |
|---|---|---|
| `bga-animations` | `BgaAnimations` | 1.0.3 |
| `bga-cards` | `BgaCards` | 1.0.15 |
| `bga-dice` | `BgaDice` | 1.3.0 |
| `bga-zoom` | `BgaZoom` | 1.0.3 |
| `bga-autofit` | `BgaAutofit` | 1.0.2 |
| `bga-score-sheet` | `BgaScoreSheet` | 1.0.1 |
| `bga-jump-to` | `BgaJumpTo` | 1.0.1 |

**Rules used when writing this file**

- Only what the `.d.ts` declares is listed. Nothing is inferred from other sources.
- "Default" columns repeat what the doc comment in the `.d.ts` states. "not stated" means the comment gives no default.
- **undocumented** means the member is declared with no doc comment; its behaviour is not described here because it would be a guess. The name and types are still exact.
- A `?` after a name means optional in the type. No `?` means the type requires it.
- The code examples in section 9 were written for this guide from the declared signatures. They type-check against the `.d.ts` but were not run; test them in Studio.
- Refresh this file when a library's major/minor version changes: `https://x.boardgamearena.net/data/game-libs/<lib>/1.x/dist/<lib>.d.ts`.

## Table of contents

1. [Loading](#1-loading)
2. [bga-animations](#2-bga-animations)
3. [bga-cards](#3-bga-cards)
4. [bga-dice](#4-bga-dice)
5. [bga-zoom](#5-bga-zoom)
6. [bga-autofit](#6-bga-autofit)
7. [bga-score-sheet](#7-bga-score-sheet)
8. [bga-jump-to](#8-bga-jump-to)
9. [Usage examples](#9-usage-examples)
10. [Oddities in the definition files](#10-oddities-in-the-definition-files)

---

## 1. Loading

Put the imports at the very top of `modules/js/Game.js`, before any class, using top-level `await`. Create the instances in `setup`, once the HTML they attach to exists.

```js
/** @type {typeof globalThis.BgaAnimations} */
const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
/** @type {typeof globalThis.BgaCards} */
const BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');
/** @type {typeof globalThis.BgaDice} */
const BgaDice = await globalThis.importEsmLib('bga-dice', '1.x');
/** @type {typeof globalThis.BgaZoom} */
const BgaZoom = await globalThis.importEsmLib('bga-zoom', '1.x');
/** @type {typeof globalThis.BgaAutofit} */
const BgaAutofit = await globalThis.importEsmLib('bga-autofit', '1.x');
/** @type {typeof globalThis.BgaScoreSheet} */
const BgaScoreSheet = await globalThis.importEsmLib('bga-score-sheet', '1.x');
/** @type {typeof globalThis.BgaJumpTo} */
const BgaJumpTo = await globalThis.importEsmLib('bga-jump-to', '1.x');
```

Import only the ones the game uses. `bga-cards` and `bga-dice` need a `BgaAnimations.Manager` instance (their settings types reference `BgaAnimations`), so always import `bga-animations` with them and copy `bga-animations.d.ts` next to their `.d.ts` for typing.

Each `.d.ts` is a `declare namespace Xxx { ... }` block: everything below is reached as `BgaCards.Manager`, `BgaCards.LineStock`, `BgaCards.sort`, and so on.

---

## 2. bga-animations

Namespace `BgaAnimations`. Exports two classes: `Manager` (what games use) and `BaseAnimationManager` (low-level helpers, reachable as `manager.base`).

### 2.1 `Manager`

```ts
new BgaAnimations.Manager(animationSettings?: AnimationManagerSettings)
```

Create exactly one for the whole game. The doc comment strongly recommends passing `animationsActive` bound to the framework's "animations active" check (the comment writes it as `() => this.bgaAnimationsActive()`; in the modern `Game.js` layout this guide uses `() => this.bga.gameui.bgaAnimationsActive()`).

| Property | Type | Meaning |
|---|---|---|
| `base` | `BaseAnimationManager` | The low-level helper object (section 2.4). |

All animation methods return a Promise that resolves when the animation is over (the declared type is `Promise<any>` unless noted).

| Method | Signature | Behaviour (from the doc comments) |
|---|---|---|
| `animationsActive` | `(): boolean` | Whether animations should run, according to the constructor settings. |
| `slideAndAttach` | `(element: HTMLElement, toElement: HTMLElement, animationSettings?: SlideAnimationSettings, insertBefore?: HTMLElement): Promise<any>` | Slides `element` to `toElement` and attaches it there. `insertBefore`: sibling to insert before (otherwise appended). |
| `swap` | `(elements: HTMLElement[], animationSettings?: SlideAnimationSettings): Promise<any>` | Swaps two elements. |
| `sequenceAnimationsAttach` | `(element, toElement, animations: ((runningAnimation: RunningAnimation, animationSettings?: AnimationSettings) => Promise<RunningAnimation>)[], animationSettings?: SequenceAnimationsSettings \| SequenceAnimationsSettings[], insertBefore?: HTMLElement): Promise<any>` | Plays a list of animation steps, then attaches the element to `toElement`. Settings can be one object or one per step. |
| `slideToScreenCenterAndAttach` | `(element, toElement, animationSettings?: SequenceAnimationsSettings \| SequenceAnimationsSettings[], insertBefore?: HTMLElement): Promise<any>` | Slides to the centre of the screen, then to `toElement`, and attaches. |
| `slideToElementAndAttach` | `(element, overElement: HTMLElement, toElement, animationSettings?: SequenceAnimationsSettings \| SequenceAnimationsSettings[], insertBefore?: HTMLElement): Promise<any>` | Slides over an intermediate element, then to `toElement`, and attaches. |
| `slideIn` | `(element, fromElement?: HTMLElement, animationSettings?: FloatingElementAnimationSettings): Promise<any>` | Slides the element in. **The element must already be attached at its destination.** |
| `slideInFromDelta` | `(element, fromDelta: { x: number; y: number }, animationSettings?: FloatingElementAnimationSettings): Promise<any>` | Same, starting from an offset instead of an element. Element must already be at its destination. |
| `fadeIn` | `(element, fromElement?: HTMLElement, animationSettings?: FloatingElementAnimationSettings): Promise<any>` | Fades the element in. Element must already be at its destination. |
| `slideOutAndDestroy` | `(element, toElement?: HTMLElement, animationSettings?: FloatingElementAnimationSettings): Promise<any>` | Slides the element out and destroys it. With `toElement`, it slides there. |
| `fadeOutAndDestroy` | `(element, toElement?: HTMLElement, animationSettings?: FloatingElementAnimationSettings): Promise<any>` | Fades the element out and destroys it. With `toElement`, a slide is triggered as well. |
| `slideFloatingElement` | `(element, fromElement: HTMLElement \| null \| undefined, toElement: HTMLElement, animationSettings?: FloatingElementAnimationSettings): Promise<any>` | Adds a floating element over another element (sliding from `fromElement`). |
| `addFloatingElement` | `(element, toElement: HTMLElement, animationSettings?: FloatingElementAnimationSettings): Promise<any>` | Adds a floating element over another element. |
| `displayMessage` | `(toElement: HTMLElement, message: string, color: string, animationSettings?: DisplayElementAnimationSettings): Promise<void>` | Floating message over an element. |
| `displayScoring` | `(toElement: HTMLElement, score: number, color: string, animationSettings?: DisplayElementAnimationSettings): Promise<void>` | Floating number over an element, prefixed `+` when positive and `-` when negative. |
| `displayBubble` | `(toElement: HTMLElement, message: string, animationSettings?: DisplayElementAnimationSettings): Promise<void>` | Floating speech bubble over an element. |
| `playParallel` | `(animations: ((index: number) => Promise<any>)[]): Promise<any>` | Runs all the given animation-producing functions at once; resolves when all end. |
| `playSequentially` | `(animations: (() => Promise<any>)[]): Promise<any>` | Runs them one after the other; resolves when all end. |
| `playInterval` | `(animations: ((index: number) => Promise<any>)[], interval?: number): Promise<void>` | Starts them with a fixed interval between starts; resolves when all end. Default interval not stated. |

The format expected for `color` in `displayMessage` / `displayScoring` is not documented in the `.d.ts`.

Protected (for subclasses only): `getFloatingElementParams(animationSettings?, defaultAnimation?)`, `addDisplayElementAnimationSettings(element, animationSettings?)`.

### 2.2 Settings interfaces

Inheritance: `AnimationManagerSettings` <- `AnimationSettings` <- `SlideAnimationSettings` <- `FloatingElementAnimationSettings` <- `DisplayElementAnimationSettings`; and `AnimationSettings` <- `SequenceAnimationsSettings`. Every per-animation settings object therefore also accepts the manager-level fields, to override them for one animation.

**`AnimationManagerSettings`** (constructor; defaults for all animations)

| Field | Type | Default | Meaning |
|---|---|---|---|
| `duration?` | `number` | `500` | Animation duration in ms. |
| `easing?` | `string` | `'ease-in-out'` | CSS easing function. |
| `fromPlaceholder?` | `'on' \| 'shrink' \| 'off'` | shrinking (value `'shrink'`) | Placeholder left at the start position. `'on'`: keeps the full space until the end. `'shrink'`: space shrinks away gradually. `'off'`: no placeholder. |
| `toPlaceholder?` | `'on' \| 'grow' \| 'off'` | growing (value `'grow'`) | Placeholder at the destination. `'on'`: full space reserved for the whole animation. `'grow'`: space grows gradually. `'off'`: none. |
| `animationsActive?` | `(() => boolean) \| boolean` | not stated | Tells whether animations are active. |

**`AnimationSettings`** adds:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `parallelAnimations?` | `ParallelAnimation[]` | not stated | Extra animations played at the same time as the main one. |
| `preserveScale?` | `boolean` | not stated | Keep the object's scale when sliding in or out. |

**`SlideAnimationSettings`** adds:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `bump?` | `number` | `1.2` | Scale bump at mid-slide, to suggest the item is picked up and put down. |

**`SequenceAnimationsSettings`** (extends `AnimationSettings`) adds:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `innerPause?` | `number` | undefined / 0 | Pause in ms between the animations. When set on one step's settings it applies after that step, unless it is the last one. |

**`FloatingElementAnimationSettings`** (extends `SlideAnimationSettings`) adds:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `fromSettings?` | `PositionSettings` | not stated | undocumented |
| `toSettings?` | `PositionSettings` | not stated | undocumented |
| `ignoreScale?` | `boolean` | `true` | Ignore the scale of the from/to elements during the animation. |
| `ignoreRotation?` | `boolean` | `true` | Ignore the rotation of the from/to elements during the animation. |
| `scale?` | `number` | not stated | A scale applied to the floating element. |

**`DisplayElementAnimationSettings`** (extends `FloatingElementAnimationSettings`) adds:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `defaultAnimation?` | `boolean` | `true` | Whether the display method's built-in animation (if it has one) is played. |
| `extraClass?` | `string` | not stated | Extra class on the animated element. |
| `extraClasses?` | `string[]` | not stated | Extra classes on the animated element. |

**`ParallelAnimation`** (an extra animation with the same duration as the main one)

| Field | Type | Default | Meaning |
|---|---|---|---|
| `applyToElement?` | `HTMLElement` | not stated | Element to animate. When unset, `applyTo` decides. |
| `applyTo?` | `'wrapper' \| 'intermediate' \| 'element'` | `'intermediate'` | `'wrapper'`: animate the main wrapper. `'intermediate'`: animate a new wrapper inserted between the main wrapper and the element. `'element'`: animate the element itself. |
| `keyframes` | `Keyframe[]` | required | Web Animations keyframes. |

**`PositionSettings`** (all fields undocumented)

| Field | Type |
|---|---|
| `includeSelfRotationAndScale?` | `boolean` |
| `ignoreScale?` | `boolean` |
| `ignoreRotation?` | `boolean` |
| `horizontalBase?` | `'left' \| 'center' \| 'right'` (type `HorizontalBase`) |
| `verticalBase?` | `'top' \| 'center' \| 'bottom'` (type `VerticalBase`) |

### 2.3 Result types

| Type | Fields |
|---|---|
| `AnimationResult` | `animation: Animation`; `element?: HTMLElement`; `animationWrapper?: HTMLElement` |
| `SurfaceAnimationResult` | `AnimationResult` + `toMatrix: DOMMatrixReadOnly \| null` |
| `RunningAnimation` | `element?` (the animated element); `wrapper?` (wrapper around it during the animation); `fromParent?` (original parent); `fromNextSibling?` (original next sibling, null if it was last); `toParent?` (destination); `toNextSibling?` (destination next sibling, null if it will be last); `fromMatrix: DOMMatrixReadOnly \| null` (computed start matrix); `toMatrix: DOMMatrixReadOnly \| null` (computed destination matrix); `toSpaceWrapper?` (temporary wrapper added at the destination); `wrappersToRemove?: HTMLElement[]` (temporary wrappers removed at the end) |

`RunningAnimation` is what each step function of `sequenceAnimationsAttach` receives and must resolve with.

### 2.4 `BaseAnimationManager` (`manager.base`)

Building blocks for custom animations. `new BaseAnimationManager()` takes no arguments; normally use the instance on `manager.base`.

| Method | Signature | Behaviour |
|---|---|---|
| `getRotationAndScaleMatrix` | `(element: HTMLElement, includeSelf?: boolean): DOMMatrix` | Rotation and scale matrix of an element relative to the top of the page. |
| `getFullMatrix` | `(element: HTMLElement, params?: PositionSettings): DOMMatrixReadOnly` | Translation, rotation and scale matrix relative to the top of the page. |
| `removeScaleFromMatrix` | `(matrix: DOMMatrix): DOMMatrix` | Returns the matrix without its scale part. |
| `removeRotationFromMatrix` | `(matrix: DOMMatrix): DOMMatrix` | Without its rotation part. |
| `removeTranslationFromMatrix` | `(matrix: DOMMatrix): DOMMatrix` | Without its translation part. |
| `createPlaceholder` | `(elem: HTMLElement): HTMLElement` | Creates a temporary div of the same size as the element. |
| `addFixedSpace` | `(element, parent: HTMLElement, insertBefore?: Element): HTMLElement` | Adds an empty space standing in for a moved object. Ignores the animation settings; the comment says to prefer `addAnimatedSpaceIfNecessary`. |
| `addAnimatedSpace` | `(element, parent, type: 'grow' \| 'shrink' \| 'on', animationSettings: AnimationSettings, insertBefore?: Element): Promise<AnimationResult>` | Makes an empty space grow or shrink. Ignores the placeholder settings; prefer the next one. |
| `addAnimatedSpaceIfNecessary` | `(element, parent, type: 'from' \| 'to', animationSettings: AnimationSettings, insertBefore?: Element): Promise<AnimationResult>` | Same, but only when the animation settings ask for a placeholder. |
| `wrapOnAnimationSurface` | `(element, positionSettings?: PositionSettings): HTMLElement` | Wraps the element and puts it on the animation surface (a div attached to the body). Required before animating on the surface. |
| `addWrapperLayer` | `(baseWrapper: HTMLElement): HTMLElement` | Adds a wrapper layer so sub-animations do not interfere with the main wrapper's animation. |
| `createBumpAnimation` | `(bump: number \| null \| undefined): ParallelAnimation \| null` | Builds the "lifted item" bump as a parallel animation. |
| `createFadeAnimation` | `(type: 'in' \| 'out'): ParallelAnimation` | Builds a fade in/out as a parallel animation. |
| `animateOnAnimationSurface` | `(animationWrapper: HTMLElement, fromMatrix: DOMMatrixReadOnly, toMatrix: DOMMatrixReadOnly, animationSettings: AnimationSettings): Promise<SurfaceAnimationResult>` | Animates a wrapped object on the surface from one matrix to another. |
| `attachToElement` | `(element, toElement: HTMLElement, insertBefore?: Element): void` | Re-parents an element (no animation). |
| `startSlideInAnimation` | `(element, fromElement?: HTMLElement, fromIgnoreScale?: boolean, fromIgnoreRotation?: boolean, preserveScale?: boolean): RunningAnimation \| null` | Prepares a slide-in: wraps the object on the surface and returns the `RunningAnimation`. |
| `startSlideOutAnimation` | `(element, toElement?: HTMLElement, fromIgnoreScale?: boolean, fromIgnoreRotation?: boolean, preserveScale?: boolean): RunningAnimation \| null` | Prepares a slide-out. |
| `startAttachAnimation` | `(element, toElement: HTMLElement, insertBefore?: HTMLElement, fromPlaceholder?: HTMLElement, toPlaceholder?: HTMLElement): RunningAnimation \| null` | Prepares an attach animation. |
| `endRunningAnimation` | `(runningAnimation: RunningAnimation): void` | Ends it: attaches the element at its final destination and removes temporary elements. |
| `removeElement` | `(element: HTMLElement \| undefined \| null): void` | Removes an element from the DOM. |
| `wait` | `(delay: number): Promise<void>` | Resolves after `delay` ms. |
| `getBoundingClientRect` | `(element: HTMLElement): DOMRect \| { x, y, top, left, bottom, right, width, height }` | Zoom-aware bounding rect, independent of how the browser treats the CSS `zoom` property. |

Protected: `pausePlaceholderGrowAnimations()`, `restorePlaceholderGrowAnimations()`.

---

## 3. bga-cards

Namespace `BgaCards`. Requires `bga-animations`. A **manager** describes one kind of card (how to build its DOM, which side shows). **Stocks** are containers created on a DOM element and registered on a manager. `T` everywhere is your card object type (whatever the server sends).

### 3.1 Exported names

| Kind | Names |
|---|---|
| Function | `sort` |
| Manager | `Manager<T>` |
| Stock classes | `CardStock<T>` (abstract base, do not instantiate), `LineStock`, `HandStock`, `SlotStock` (extends `LineStock`), `GridStock` (extends `SlotStock`), `Deck`, `DiscardDeck`, `AllVisibleDeck`, `ScrollableStock`, `ManualPositionStock`, `VoidStock` |
| Helper class | `CardCounter<T>` (created by stocks when the `counter` setting is given) |
| Settings interfaces | `CardManagerSettings`, `AutoPlaceSettings`, `CardStockSettings`, `SelectionStyle`, `CardCounterSettings`, `AddCardSettings`, `RemoveCardSettings`, `FlipCardSettings`, `LineStockSettings`, `HandStockSettings`, `SlotStockSettings`, `AddCardToSlotSettings`, `GridStockSettings`, `AddCardToGridSettings`, `DeckSettings`, `AddCardToDeckSettings`, `RemoveCardFromDeckSettings`, `ShuffleAnimationSettings`, `DiscardDeckSettings`, `AllVisibleDeckSettings`, `ScrollableStockSettings`, `ScrollableStockButtonSettings`, `AddCardToVoidStockSettings` |
| Types | `CardsInput<T>`, `SortFunction<T>`, `CardSelectionMode`, `CardClickEventFilter`, `SideOrAngle`, `SideOrAngleOrCenter`, `SlotId`, `GridStockCoordinates` |

Small types:

| Type | Definition | Notes |
|---|---|---|
| `CardsInput<T>` | `T[] \| Record<string \| number, T>` | Every "several cards" parameter accepts an array **or** an object keyed by id. |
| `SortFunction<T>` | `(a: T, b: T) => number` | Standard comparator. |
| `CardSelectionMode` | `'none' \| 'single' \| 'multiple'` | |
| `CardClickEventFilter` | `'selectable' \| 'stock-selectable' \| 'all'` | `'selectable'`: `onCardClick` fires only for selectable cards. `'stock-selectable'`: fires whenever the stock is selectable, even on a disabled card. `'all'`: fires even when the stock is not selectable. |
| `SideOrAngle` | `'top-left' \| 'top-right' \| 'bottom-left' \| 'bottom-right' \| 'top' \| 'bottom' \| 'left' \| 'right'` | |
| `SideOrAngleOrCenter` | `SideOrAngle \| 'center'` | |
| `SlotId` | `number \| string` | |
| `GridStockCoordinates` | `{ x: number; y: number }` | |

### 3.2 Sorting helper

```ts
BgaCards.sort<T>(...sortedFields: string[]): SortFunction<T>
```

Builds a comparator from field names, in priority order. Prefix a field with `-` for descending order. Example: `BgaCards.sort('type', '-type_arg')` sorts by `type` ascending, then `type_arg` descending. (The doc comment on the `sort` setting calls it `sortFunction(...)`; the exported function is named `sort`.)

Warning from the doc comment: the values must be properly typed. If the fields hold strings, `'11'` sorts before `'2'`. Convert server strings to numbers before handing cards to a sorted stock.

Use it in the `sort` stock setting or with `stock.setSort(...)`.

### 3.3 `Manager<T>`

```ts
new BgaCards.Manager<T>(settings: CardManagerSettings<T>)
```

**`CardManagerSettings<T>`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `animationManager` | `BgaAnimations.Manager` | **required** | The game's single animation manager. |
| `cardWidth` | `number` | **required** | Card width in px. |
| `cardHeight` | `number` | **required** | Card height in px. |
| `type?` | `string` | `` `${yourgamename}-card` `` | Name of this kind of card. Each manager must have a different one. The card element gets this as a class; each side gets `${type}-front` / `${type}-back`. |
| `getId?` | `(card: T) => string \| number` | `card.id` | Unique id per card; used to build the card div's id. |
| `setupDiv?` | `(card: T, element: HTMLDivElement) => void` | none | Populate the card's **main** div: classes or `dataset` shared by both sides. No visuals here; those go on the front/back divs. |
| `setupFrontDiv?` | `(card: T, element: HTMLDivElement) => void` | none | Populate the front div: classes/dataset to show the right face, translated text. |
| `setupBackDiv?` | `(card: T, element: HTMLDivElement) => void` | none | Populate the back div. |
| `isCardVisible?` | `(card: T) => boolean` | `card.type` is truthy | `true` = front side shown. Use `() => true` when all cards are always face up. |
| `getCardRotation?` | `(card: T) => number` | returns `0` | Rotation of the card. Unit not stated. |
| `fakeCardGenerator?` | `(deckId: string) => T` | an empty card with only `id` set | Produces the fake card used as the automatic top card of a deck (usually just enough data to show a back). |
| `cardBorderRadius?` | `string` | not stated | CSS border radius, e.g. `'10px'`, `'50%'`. |
| `cardClickEventFilter?` | `CardClickEventFilter` | `'selectable'` | Which clicks reach `onCardClick`. Stocks can override. |
| `selectableCardStyle?` | `SelectionStyle` | class `bga-cards_selectable-card` | Style of selectable cards. |
| `unselectableCardStyle?` | `SelectionStyle` | class `bga-cards_unselectable-card` | Style of cards that are not selectable while the stock is. |
| `selectedCardStyle?` | `SelectionStyle` | class `bga-cards_selected-card` | Style of selected cards. |
| `selectableSlotStyle?` | `SelectionStyle` | class `bga-cards_selectable-slot` | Style of selectable slots (SlotStock / GridStock). |
| `unselectableSlotStyle?` | `SelectionStyle` | class `bga-cards_unselectable-slot` | Style of unselectable slots. |
| `selectedSlotStyle?` | `SelectionStyle` | class `bga-cards_selected-slot` | Style of selected slots. |
| `lastPlayedCardStyle?` | `SelectionStyle` | class `bga-cards_last-played-card` | Style of the "last played" marker. |
| `autoPlace?` | `AutoPlaceSettings<T>` | not stated | Options for `placeCard` / `placeCards`. |

**`SelectionStyle`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `class?` | `string \| null` | manager's class when unset on a stock | CSS class applied for this state. |
| `outlineSize?` | `number` | `5` (px) | Outline size. |
| `outlineColor?` | `string` | `'orange'` for the selectable dashes, `'blueviolet'` for the selected line | Outline colour. |

**`AutoPlaceSettings<T>`**

| Field | Type | Meaning |
|---|---|---|
| `addSettings?` | `(card: T) => AddCardSettings \| undefined` | Settings used when `placeCard` adds a card to the stock whose `autoPlace` matched. Returning `{ fromElement: someElement }` gives a slide-in from an off-stock point such as a player panel. Called only when a stock matches. |
| `removeSettings?` | `(card: T) => RemoveCardSettings \| undefined` | Settings used when the card matches **no** stock. `{}` removes the card from its current stock without error; `{ slideTo: element }` animates before removing. |

**Manager members**

| Member | Signature | Behaviour |
|---|---|---|
| `animationManager` | property: `BgaAnimations.Manager` | The animation manager given in the settings. |
| `addStock` | `(stock: CardStock<T>): void` | undocumented (stock constructors register themselves on the manager, so games do not normally call it). |
| `removeStock` | `(stock: CardStock<T>): void` | undocumented (`stock.remove()` unregisters the stock). |
| `getId` | `(card: T): string \| number` | The card's id (via the `getId` setting). |
| `getCardElementId` | `(card: T): string` | The DOM id of the card's element. |
| `getType` | `(): string` | The card type: the setting, or the default one. |
| `createCardElement` | `(card: T, initialSide?: 'auto' \| 'front' \| 'back'): HTMLDivElement` | undocumented. |
| `getCardElement` | `(card: T): HTMLElement` | The element of an existing card. |
| `getCardSideElements` | `(card: T): HTMLElement[]` | The elements of the card's faces. |
| `getCardSideElementsFromCardElement` | `(element: HTMLElement): HTMLElement[] \| undefined` | Same, from the card element. |
| `removeCard` | `(card: T, settings?: RemoveCardSettings): Promise<boolean>` | Removes a card (whatever stock holds it). |
| `getCardStock` | `(card: T): CardStock<T>` | The stock currently containing the card. |
| `isCardVisible` | `(card: T): boolean` | Whether the card should show its front: the `isCardVisible` setting, else whether `card.type` is defined. |
| `getCardRotation` | `(card: T): number` | The `getCardRotation` setting, else `0`. |
| `setCardVisible` | `(card: T, visible?: boolean, settings?: FlipCardSettings): void` | Shows the front (`true`) or back (`false`). When `visible` is omitted, uses `isCardVisible(card)`. |
| `flipCard` | `(card: T, settings?: FlipCardSettings): void` | Flips the card to its other side. |
| `updateCardInformations` | `(card: T, settings?: Omit<FlipCardSettings, 'updateData'>): void` | Replaces the stored card data. For revealing a card that only had an id (back shown) once the full data arrives. |
| `getCardWidth` | `(): number \| undefined` | The `cardWidth` setting. |
| `getCardHeight` | `(): number \| undefined` | The `cardHeight` setting. |
| `getCardBorderRadius` | `(): string \| undefined` | The `cardBorderRadius` setting. |
| `getCardClickEventFilter` | `(): CardClickEventFilter` | Default `'selectable'`. |
| `getSelectableCardStyle` / `getUnselectableCardStyle` / `getSelectedCardStyle` | `(): SelectionStyle` | The card styles (defaults as in the settings table). |
| `getSelectableSlotStyle` / `getUnselectableSlotStyle` / `getSelectedSlotStyle` | `(): SelectionStyle` | The slot styles. |
| `getLastPlayedCardStyle` | `(): SelectionStyle` | The last-played style. |
| `getFakeCardGenerator` | `(): (deckId: string) => T` | undocumented. |
| `setLastPlayedCard` | `(card: T \| null, color?: string, cardClass?: string): void` | Marks one card as last played and removes the mark from the others. `color`: usually the player colour. `cardClass`: limits the removal to cards having that class. |
| `setLastPlayedCards` | `(cards: CardsInput<T> \| null, color?: string, cardClass?: string): void` | Same for several cards. |
| `placeCard` | `(card: T): Promise<boolean>` | Puts the card in the stock whose `autoPlace` predicate accepts it (see `AutoPlaceSettings`). |
| `placeCards` | `(cards: CardsInput<T>): Promise<Promise<boolean>[]>` | Same for several cards. Note the return type: a promise of an array of promises. |

### 3.4 Card visibility and flipping

Which side is up is decided by `isCardVisible(card)` on the manager. Hidden cards are typically sent by the server with only an `id` (no `type`), which the default rule renders face down.

| Operation | Call |
|---|---|
| Add a card with a forced side | `stock.addCard(card, { initialSide: 'back', finalSide: 'front' })` |
| Reveal a card that was only an id | `manager.updateCardInformations(fullCard)` or `stock.setCardVisible(fullCard, true)` |
| Hide / show | `stock.setCardVisible(card, visible, settings?)` (stock version: `visible` is required) or `manager.setCardVisible(card, visible?, settings?)` |
| Toggle | `stock.flipCard(card, settings?)` / `manager.flipCard(card, settings?)` |

**`FlipCardSettings`** ("the new data" = the card object passed as first argument)

| Field | Type | Default | Meaning |
|---|---|---|---|
| `updateData?` | `boolean` | `true` | Store the new data, so the stock's `getCards()` returns it. |
| `updateMain?` | `boolean` | `true` | Re-run `setupDiv`. |
| `updateFront?` | `boolean` | `true` | Re-run `setupFrontDiv` with the new data. |
| `updateBack?` | `boolean` | `false` | Re-run `setupBackDiv` with the new data. |
| `updateMainDelay?` | `number` | `0` | Delay in ms before `updateMain`. |
| `updateFrontDelay?` | `number` | `500` | Delay in ms before `updateFront`, so the old front stays visible during the flip. |
| `updateBackDelay?` | `number` | `0` | Delay in ms before `updateBack`. |

### 3.5 `CardStock<T>`: members shared by every stock

`CardStock` is the abstract base. Everything here is available on all the stock classes of section 3.7.

```ts
new XxxStock<T>(manager: Manager<T>, element: HTMLElement, settings?)
```

`element` should be an **empty** HTML element. The constructor registers the stock on the manager.

**`CardStockSettings<T>`** (accepted by every stock; each class adds its own fields)

| Field | Type | Default | Meaning |
|---|---|---|---|
| `sort?` | `SortFunction<T>` | unset: no sorting, new cards go at the end | Keeps the stock sorted. See section 3.2. |
| `cardClickEventFilter?` | `CardClickEventFilter` | manager's | Per-stock override. |
| `selectableCardStyle?` | `SelectionStyle` | manager's | Per-stock override. |
| `unselectableCardStyle?` | `SelectionStyle` | manager's | Per-stock override. |
| `selectedCardStyle?` | `SelectionStyle` | manager's | Per-stock override. |
| `lastPlayedCardStyle?` | `SelectionStyle` | class `bga-cards_last-played-card` | Per-stock override. |
| `counter?` | `CardCounterSettings` | unset: no counter shown | Shows a card counter on the stock. |
| `autoPlace?` | `(card: T) => boolean` | unset: cards must be added manually | Predicate telling `manager.placeCard(card)` that this card belongs here, e.g. `card => card.location === 'hand' && card.location_arg == myId`. |

**`CardCounterSettings`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `show?` | `boolean` | `true` | Show the counter. |
| `position?` | `SideOrAngleOrCenter` | `'bottom'` | Where the counter sits. |
| `extraClasses?` | `string` | `'round'` | Space-separated classes. Built-in ones: `round`, `text-shadow`. |
| `hideWhenEmpty?` | `boolean` | `true` (see note) | The comment reads "Show the counter when empty. Default true.", which contradicts the field name. Set it explicitly and test. |
| `counterId?` | `string` | unset | Id for the counter element (e.g. to attach a tooltip). |
| `size?` | `number` | `10` | Counter size as a percentage of the card dimensions. |

**Callback properties** (assign a function)

| Property | Signature | Fired when |
|---|---|---|
| `onSelectionChange?` | `(selection: T[], lastChange: T \| null) => void` | The selection changes. `selection`: all selected cards of this stock. `lastChange`: the card just selected or unselected. |
| `onCardClick?` | `(card: T) => void` | A card is clicked (subject to the click event filter). |
| `onCardCountChange?` | `(cardCount: number) => void` | The card count changes. |
| `onCardAdded?` | `(card: T) => void` | A card is added to the stock. |
| `onCardRemoved?` | `(card: T) => void` | A card is removed from the stock. |

**Content**

| Method | Signature | Behaviour |
|---|---|---|
| `getCards` | `(): T[]` | The cards in the stock. |
| `getCardCount` | `(): number` | Number of cards as the player perceives it: for decks the declared card number, for stocks showing all their cards the real count. |
| `isEmpty` | `(): boolean` | Whether the stock is empty. |
| `contains` | `(card: T): boolean` | Whether the card is in the stock. |
| `getElement` | `(): HTMLElement` | The stock's element. |
| `getCardElement` | `(card: T): HTMLElement` | The element generated for a card of this stock. |
| `remove` | `(): void` | Removes the stock and unregisters it from the manager. |
| `shouldPlaceCard` | `(card: T): boolean` | Result of this stock's `autoPlace` predicate. |

**Adding and removing**

| Method | Signature | Behaviour |
|---|---|---|
| `addCard` | `(card: T, settings?: AddCardSettings): Promise<boolean>` | Adds a card. Resolves when the animation is done: `true` if it was animated, `false` if not. |
| `addCards` | `(cards: CardsInput<T>, settings?: AddCardSettings, shift?: number \| boolean): Promise<boolean>` | Adds several cards. `shift` as a number: ms between each card's start. `shift: true`: chain the animations one after another. |
| `removeCard` | `(card: T, settings?: RemoveCardSettings): Promise<boolean>` | Removes a card from the stock. |
| `removeCards` | `(cards: CardsInput<T>, settings?: RemoveCardSettings): Promise<boolean>` | Removes several cards. |
| `removeAll` | `(settings?: RemoveCardSettings): Promise<boolean>` | Removes every card. |
| `cardRemoved` | `(card: T, settings?: RemoveCardSettings): void` | Notifies the stock that a card has left it (bookkeeping; used by the library when a card moves to another stock). |

**`AddCardSettings`** extends `BgaAnimations.SlideAnimationSettings`, so `duration`, `easing`, `fromPlaceholder`, `toPlaceholder`, `animationsActive`, `parallelAnimations`, `preserveScale` and `bump` (section 2.2) are all accepted here too.

| Field | Type | Default | Meaning |
|---|---|---|---|
| `fromStock?` | `CardStock<any>` | not stated | Stock to take the card from; the card is removed from it automatically. |
| `fromElement?` | `HTMLElement` | not stated | Element the card slides in from (e.g. a player panel, a deck element). |
| `initialSide?` | `'auto' \| 'front' \| 'back'` | `'auto'` (= `isCardVisible`) | Side shown at the start of the animation. Ignored when the card element already exists. |
| `finalSide?` | `'auto' \| 'front' \| 'back'` | same as `initialSide` | Side shown at the end. |
| `forceToElement?` | `HTMLElement` | not stated | undocumented. |
| `index?` | `number` | end of the list | Position to insert at. Do not use together with `sort` (the sort wins). |
| `selectable?` | `boolean` | `true` | Whether the added card is selectable. Ignored when the stock is not selectable. |
| `fadeIn?` | `boolean` | not stated | Adds a fade-in when the card comes from an invisible or abstract element. |
| `autoUpdateCardNumber?` | `boolean` | `true` | For counters: update the card count automatically. |

**`RemoveCardSettings`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `slideTo?` | `HTMLElement` | not stated | undocumented in the `.d.ts` (elsewhere the comments describe `{ slideTo: destinationElement }` as "an animation before removing the card"). |
| `fadeOut?` | `boolean` | not stated | undocumented. |
| `autoUpdateCardNumber?` | `boolean` | `true` | For counters: update the card count automatically. |

**Selection**

| Method | Signature | Behaviour |
|---|---|---|
| `getSelectionMode` | `(): CardSelectionMode` | undocumented. |
| `setSelectionMode` | `(selectionMode: CardSelectionMode, selectableCards?: CardsInput<T>): void` | Makes the stock selectable (`'single'` / `'multiple'`) or not (`'none'`, which also unselects everything). `selectableCards`: restricts which cards can be picked (all when omitted); it calls `setSelectableCards`. |
| `setSelectableCards` | `(selectableCards?: CardsInput<T>): void` | Applies the selectable / unselectable style to each card. All cards are selectable when omitted. |
| `getSelection` | `(): T[]` | The selected cards. |
| `isSelectable` | `(card: T): boolean` | Whether the card is selectable. |
| `isSelected` | `(card: T): boolean` | Whether the card is selected. |
| `selectCard` | `(card: T, silent?: boolean): void` | Selects a card. `silent` is undocumented. |
| `unselectCard` | `(card: T, silent?: boolean): void` | Unselects a card. |
| `selectAll` | `(silent?: boolean): void` | Selects all cards. |
| `unselectAll` | `(silent?: boolean): void` | Unselects all cards. |
| `removeSelectionClasses` | `(card: T): void` | undocumented. |
| `removeSelectionClassesFromElement` | `(cardElement: HTMLElement): void` | undocumented. |

All selection methods are synchronous (`void`), while add/remove return promises.

**Visibility, sorting, styles, last played**

| Method | Signature | Behaviour |
|---|---|---|
| `setCardVisible` | `(card: T, visible: boolean, settings?: FlipCardSettings): void` | Shows the front or the back. |
| `flipCard` | `(card: T, settings?: FlipCardSettings): void` | Flips the card. |
| `setSort` | `(sort?: SortFunction<T>): void` | Changes the sort function. When one is given, the stock is re-sorted with it. |
| `getCardClickEventFilter` | `(): CardClickEventFilter` | Stock value, else the manager's. |
| `getSelectableCardStyle` / `getUnselectableCardStyle` / `getSelectedCardStyle` / `getLastPlayedCardStyle` | `(): SelectionStyle` | Stock value, else the manager's. |
| `setLastPlayedCards` | `(cards: CardsInput<T> \| null, color?: string): void` | Marks these cards as last played and clears the previous marks. `color`: usually the player colour. |
| `removeLastPlayedCardsClass` | `(cardClass?: string): void` | Removes the last-played mark. |

Protected (for subclasses): `canAddCard`, `addExistingCardElement`, `addUnexistingCardElement`, `getNewCardIndex`, `addCardElementToParent`, `setSelectableCard`, `bindClick`, `cardClick`, `animationFromElement`, `cardOrderChanged`, `cardNumberUpdated`, `setSelectionStyleOverrides`.

### 3.6 `CardCounter<T>`

Created by a stock that has the `counter` setting; rarely used directly.

```ts
new BgaCards.CardCounter<T>(manager: Manager<T>, element: HTMLElement, settings?: CardCounterSettings)
```

| Method | Signature | Behaviour |
|---|---|---|
| `setCardCount` | `(cardCount: number): void` | undocumented. |

### 3.7 Stock classes

Summary (all extend `CardStock` and so have everything in section 3.5):

| Class | Extends | Constructor `settings` | What it is |
|---|---|---|---|
| `LineStock` | `CardStock` | optional `LineStockSettings` | Basic list of cards, flex-based. |
| `HandStock` | `CardStock` | **required** `HandStockSettings` | The player's hand, overlapping and optionally fan-shaped; floats at the bottom of the viewport when its place is below the screen. |
| `SlotStock` | `LineStock` | **required** `SlotStockSettings` | Fixed named slots, some possibly empty. |
| `GridStock` | `SlotStock` | **required** `GridStockSettings` | Slots addressed by `{ x, y }`, growable. |
| `Deck` | `CardStock` | **required** `DeckSettings` | Pile with fake 3D thickness, a card number and a top card. |
| `DiscardDeck` | `CardStock` | optional `DiscardDeckSettings` | Pile whose cards are slightly misaligned. |
| `AllVisibleDeck` | `CardStock` | **required** `AllVisibleDeckSettings` | Pile that spreads to show all cards on hover/press. |
| `ScrollableStock` | `CardStock` | **required** `ScrollableStockSettings` | Row with left/right scroll buttons when content overflows. |
| `ManualPositionStock` | `CardStock` | **required** `CardStockSettings` + an `updateDisplay` function | You position the cards yourself. |
| `VoidStock` | `CardStock` | optional `CardStockSettings` | Sink: cards slide there and are removed. |

When `settings` is required but you have nothing to set, pass `{}` (all its fields are optional unless marked required below).

#### `LineStock<T>`

```ts
new BgaCards.LineStock<T>(manager, element, settings?: LineStockSettings<T>)
```

`LineStockSettings<T>` = `CardStockSettings<T>` plus:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `wrap?` | `'wrap' \| 'nowrap'` | `'wrap'` | Whether the line wraps when needed. |
| `direction?` | `'row' \| 'column'` | `'row'` | Line direction. |
| `center?` | `boolean` | `true` | Centre the line. |
| `gap?` | `string` | `'8px'` | CSS gap between cards. |

No extra methods.

#### `HandStock<T>`

```ts
new BgaCards.HandStock<T>(manager, element, settings: HandStockSettings<T>)
```

If the stock's place is not visible because it is below the viewport, the hand floats at the bottom of the viewport (handled by an IntersectionObserver).

`HandStockSettings<T>` = `CardStockSettings<T>` plus:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `cardOverlap?` | `number` | `25` | Card overlap, in % of the card width. |
| `fanShaped?` | `boolean` | `true` | Fan-shaped layout. |
| `emptyHandMessage?` | `string` | `null` | Message shown when the hand is empty. |
| `floatLeftMargin?` | `number` | not stated | Left margin of the floating hand (e.g. to clear a floating help button at bottom left). |
| `floatRightMargin?` | `number` | not stated | Right margin of the floating hand. |
| `floatZIndex?` | `number` | not stated | z-index of the floating hand. |

Overrides `addCard(card, settings?: AddCardSettings)` and `cardRemoved(card, settings?)`. No extra public methods. Protected: `cardOrderChanged`, `watchFloatingState`, `watchHandSize`, `getMiddleIndexes`, `updateCardPositions`, `getCardTransform`.

#### `SlotStock<T>`

```ts
new BgaCards.SlotStock<T>(manager, element, settings: SlotStockSettings<T>)
```

`SlotStockSettings<T>` = `LineStockSettings<T>` plus:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `slotsIds` | `SlotId[]` | **required** | Ids of the slots (numbers or strings). |
| `mapCardToSlot` | `(card: T) => SlotId` | **required** | Which slot a card goes to when none is given in `addCard`. |
| `slotClasses?` | `string[]` | not stated | Classes applied to each slot. |
| `selectableSlotStyle?` | `SelectionStyle` | manager's | Per-stock override. |
| `unselectableSlotStyle?` | `SelectionStyle` | manager's | Per-stock override. |
| `selectedSlotStyle?` | `SelectionStyle` | manager's | Per-stock override. |

`AddCardToSlotSettings` = `AddCardSettings` plus `slot?: SlotId` (the slot to place the card on).

Callback properties (in addition to the `CardStock` ones):

| Property | Signature | Fired when |
|---|---|---|
| `onSlotSelectionChange?` | `(selection: SlotId[], lastChange: SlotId \| null) => void` | The slot selection changes. |
| `onSlotClick?` | `(slotId: SlotId) => void` | A slot is clicked. |

| Method | Signature | Behaviour |
|---|---|---|
| `addCard` | `(card: T, settings?: AddCardToSlotSettings): Promise<boolean>` | Adds a card to `settings.slot`, else to the slot given by `mapCardToSlot`. |
| `getSlotsIds` | `(): SlotId[]` | undocumented. |
| `setSlotsIds` | `(slotsIds: SlotId[]): void` | Replaces the slot ids. **Empties the stock** before re-creating the slots. |
| `addSlotsIds` | `(newSlotsIds: SlotId[]): void` | Adds slots; existing ones are neither changed nor emptied. |
| `removeSlot` | `(slotId: SlotId): void` | undocumented. |
| `swapCards` | `(cards: CardsInput<T>, settings?: AddCardSettings): Promise<any>` | Swaps cards inside the slot stock. The comment says the settings are for "`updateInformations` and `selectable`". |
| `setSlotSelectionMode` | `(selectionMode: CardSelectionMode, selectableSlots?: SlotId[]): void` | Makes the **slots** selectable. `'none'` unselects all slots. `selectableSlots`: all when omitted. |
| `setSelectableSlots` | `(slotIds?: SlotId[]): void` | Sets the selectable class on each slot; all when omitted. |
| `selectSlot` / `unselectSlot` | `(slotId: SlotId): void` | Selects / unselects one slot. |
| `selectAllSlots` / `unselectAllSlots` | `(): void` | Selects / unselects all slots. |
| `getSlotSelection` | `(): SlotId[]` | The selected slots. |
| `isSlotSelected` | `(slotId: SlotId): boolean` | Whether the slot is selected. |
| `getSelectableSlotStyle` / `getUnselectableSlotStyle` / `getSelectedSlotStyle` | `(): SelectionStyle` | Stock value, else the manager's. |
| `removeSlotSelectionClasses` | `(slotId: SlotId): void` | undocumented. |
| `removeSlotSelectionClassesFromElement` | `(slotElement: HTMLElement): void` | undocumented. |

Slot selection is separate from card selection: a slot stock has both `setSelectionMode` (cards) and `setSlotSelectionMode` (slots). Protected: `setSlotSelectionStyleOverrides`, `createSlot`, `canAddCard`, `setSelectableSlot`.

#### `GridStock<T>`

```ts
new BgaCards.GridStock<T>(manager, element, settings: GridStockSettings<T>)
```

`GridStockSettings<T>` = `SlotStockSettings<T>` **without** `slotsIds` and `mapCardToSlot`, plus:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `mapCardToCoordinates?` | `(card: T) => GridStockCoordinates` | not stated | Where a card goes automatically. |
| `minX?`, `minY?`, `maxX?`, `maxY?` | `number` | not stated | Bounds of the grid; useful for a fixed-size grid. |

`AddCardToGridSettings` = `AddCardToSlotSettings` plus `coordinates: GridStockCoordinates` (declared **required** when a settings object is passed).

| Method | Signature | Behaviour |
|---|---|---|
| `addCard` | `(card: T, settings?: AddCardToGridSettings): Promise<boolean>` | undocumented override. |
| `makeSlotForCoordinates` | `(coordinates: GridStockCoordinates): void` | Expands the grid until a slot exists at these coordinates. |
| `makeSlotsForCoordinates` | `(coordinatesList: GridStockCoordinates[]): void` | Same for several coordinates. |
| `getMinX` / `getMinY` / `getMaxX` / `getMaxY` | `(): number` | undocumented. |
| `extendToX` | `(x: number): void` | Expands the grid until slots exist for this x. |
| `extendToY` | `(y: number): void` | Expands the grid until slots exist for this y. |
| `addSlotsIds` | `(newSlotsIds: string[]): void` | undocumented override. |
| `addColumnToTheLeft` / `addColumnToTheRight` | `(): void` | Adds a column of slots on that side. |
| `addRowToTheTop` / `addRowToTheBottom` | `(): void` | Adds a row of slots on that side. |
| `removeLeftmostColumn` / `removeRightmostColumn` | `(): void` | Removes that column of slots, and any cards in it. |
| `removeTopRow` / `removeBottomRow` | `(): void` | Removes that row of slots, and any cards in it. |
| `gridSlotExists` | `(coordinates: GridStockCoordinates): boolean` | Whether a slot exists at these coordinates. |
| `setSelectableGridSlots` | `(coordinates?: GridStockCoordinates[]): void` | undocumented. |
| `setGridSlotSelectionMode` | `(selectionMode: CardSelectionMode, selectableCoordinates?: GridStockCoordinates[]): void` | undocumented. |
| `removeEmptySurroundingSlots` | `(): void` | Trims border rows and columns until no unnecessary empty space surrounds the cards. |

Protected: `getGridSlotId(coordinates): string` (how coordinates map to a slot id is not public), `createSlot`, `updateGridTemplateAreas`, `setSelectableGridSlot`. `GridStock` also inherits every `SlotStock` member (`onSlotClick` etc. receive `SlotId` values).

#### `Deck<T>`

```ts
new BgaCards.Deck<T>(manager, element, settings: DeckSettings<T>)
```

A pile with a fake thickness effect. The deck tracks a **card number** separately from the card elements it actually holds: by default only the top card exists in the DOM.

`DeckSettings<T>` = `CardStockSettings<T>` plus:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `topCard?` | `T` | not stated | The current top card. |
| `cardNumber?` | `number` | `0` | Current number of cards in the deck. |
| `autoUpdateCardNumber?` | `boolean` | not stated | Update the card number automatically when a card is added or removed. |
| `autoRemovePreviousCards?` | `boolean` | `true` | Remove the cards under a new top card, so players cannot read the deck content with the browser inspector. |
| `thicknesses?` | `number[]` | `[0, 2, 5, 10, 20, 30]` | Card-count thresholds; each one reached adds 1px of pile thickness. |
| `shadowDirection?` | `SideOrAngle` | `'bottom-right'` | Direction of the thickness shadow. |
| `fakeCardGenerator?` | `(deckId: string) => T` | manager's `fakeCardGenerator` | Produces the fake top card. |

Remember the inherited `counter` setting to display the number on the deck.

`AddCardToDeckSettings` = `AddCardSettings` plus `autoRemovePreviousCards?: boolean` (default `true`). `RemoveCardFromDeckSettings` = `RemoveCardSettings` with `autoUpdateCardNumber?: boolean`.

| Method | Signature | Behaviour |
|---|---|---|
| `getCardNumber` | `(): number` | The deck's card number. |
| `setCardNumber` | `(cardNumber: number, topCard?: T \| null \| undefined): Promise<boolean>` | Sets the card number. `topCard` omitted: a fake top card is generated. `topCard: null`: no new top card is generated. |
| `addCard` | `(card: T, settings?: AddCardToDeckSettings): Promise<boolean>` | undocumented override (the added card becomes the top card per the `autoRemovePreviousCards` comment). |
| `getTopCard` | `(): T \| null` | undocumented. |
| `shuffle` | `(settings?: ShuffleAnimationSettings<T>): Promise<boolean>` | Plays a shuffle animation on the deck; resolves when it ends. Purely visual. |
| `getCardCount` | `(): number` | For a deck: the number the player thinks is there (the card number). |
| `cardRemoved` | `(card: T, settings?: RemoveCardFromDeckSettings): void` | override. |
| `removeAll` | `(settings?: RemoveCardFromDeckSettings): Promise<boolean>` | override. |

**`ShuffleAnimationSettings<T>`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `animatedCardsMax?` | `number` | `10` | Number of cards used in the animation (the card number is used when smaller). |
| `fakeCardSetter?` | `(card: T, index: number) => void` | the deck's `fakeCardGenerator` (or the manager's) | Sets up each animated card; it should only show a back. |
| `pauseDelayAfterAnimation?` | `number` | `500` | Pause in ms after the shuffle, so a following animation reads as separate. |

Protected: `getFakeCard()`.

#### `DiscardDeck<T>`

```ts
new BgaCards.DiscardDeck<T>(manager, element, settings?: DiscardDeckSettings<T>)
```

A discard pile: cards are deliberately not perfectly aligned.

`DiscardDeckSettings<T>` = `CardStockSettings<T>` plus:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `maxHorizontalShift?` | `number` | `5` | Max horizontal offset from centre, in % of the card width. |
| `maxVerticalShift?` | `number` | `5` | Max vertical offset from centre, in % of the card height. |
| `maxRotation?` | `number` | `5` | Max rotation in degrees. |

Overrides `addCard(card, settings?: AddCardSettings)`. No extra public methods. Unlike `Deck`, it has no card number, no fake top card and no `autoRemovePreviousCards`. Protected: `getRand`, `getMargins`.

#### `AllVisibleDeck<T>`

```ts
new BgaCards.AllVisibleDeck<T>(manager, element, settings: AllVisibleDeckSettings<T>)
```

A pile whose full content the player can see by hovering or pressing it.

`AllVisibleDeckSettings<T>` = `CardStockSettings<T>` plus:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `shift?` | `string` | `3` (as written in the comment; the type is `string`, unit not stated) | Shift between cards. Ignored when both `verticalShift` and `horizontalShift` are set. |
| `verticalShift?` | `string` | `3` | Vertical shift between cards; overrides `shift`. |
| `horizontalShift?` | `string` | `3` | Horizontal shift between cards; overrides `shift`. |
| `direction?` | `'vertical' \| 'horizontal'` | `'vertical'` | Direction in which the pile expands. |

| Method | Signature | Behaviour |
|---|---|---|
| `setOpened` | `(opened: boolean): void` | `true`: always opened, all cards entirely visible. `false`: opens only on hover/touch. |
| `addCard` | `(card: T, settings?: AddCardSettings): Promise<boolean>` | override. |
| `cardRemoved` | `(card: T): void` | override. |

#### `ScrollableStock<T>`

```ts
new BgaCards.ScrollableStock<T>(manager, elementWrapper: HTMLElement, settings: ScrollableStockSettings<T>)
```

A row with buttons to scroll left/right when the content is wider than the available width. Note the element parameter is a **wrapper**.

`ScrollableStockSettings<T>` = `CardStockSettings<T>` plus:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `leftButton` | `ScrollableStockButtonSettings` | **required** | Left button settings. |
| `rightButton` | `ScrollableStockButtonSettings` | **required** | Right button settings. |
| `scrollStep?` | `number` | not stated | Scroll distance in px per button click. |
| `scrollbarVisible?` | `boolean` | `true` | Show the scrollbar. |
| `buttonGap?` | `string` | `'0'` | CSS gap between the buttons and the card container. |
| `center?` | `boolean` | `true` | Centre the line. |
| `gap?` | `string` | `'8px'` | CSS gap between cards. |

`ScrollableStockButtonSettings`: `html?: string` (HTML put in the button), `classes?: string[]` (classes added to the button). Both optional, so `{}` is a valid button.

No extra public methods. Protected: `createButton(side, settings)`, `scroll(side)`.

#### `ManualPositionStock<T>`

```ts
new BgaCards.ManualPositionStock<T>(
    manager, element,
    settings: CardStockSettings<T>,
    updateDisplay: (element: HTMLElement, cards: T[], lastCard: T, stock: ManualPositionStock<T>) => any
)
```

A stock where you place the cards yourself. `updateDisplay` (4th constructor argument, required) receives the stock element, the cards, the last card concerned and the stock. When exactly it is called is not documented in the `.d.ts`; the class overrides `addCard` and `cardRemoved`.

| Method | Signature | Behaviour |
|---|---|---|
| `addCard` | `(card: T, settings?: AddCardSettings): Promise<boolean>` | Adds a card. |
| `cardRemoved` | `(card: T, settings?: RemoveCardSettings): void` | override. |

#### `VoidStock<T>`

```ts
new BgaCards.VoidStock<T>(manager, element, settings?: CardStockSettings<T>)
```

A stock that makes cards disappear: to remove discarded cards automatically, or to represent a bag.

`AddCardToVoidStockSettings` = `AddCardSettings` plus:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `remove?` | `boolean` | `true` | Remove the card once added. Set `false` to send a card to the void and then animate it on to another stock. |

| Method | Signature | Behaviour |
|---|---|---|
| `addCard` | `(card: T, settings?: AddCardToVoidStockSettings): Promise<boolean>` | Slides the card to the void (then removes it unless `remove: false`). |
| `addCards` | `(cards: CardsInput<T>, settings?: AddCardToVoidStockSettings, shift?: number \| boolean): Promise<boolean>` | Same for several cards; `shift` as in `CardStock.addCards`. |

### 3.8 Selection in practice

1. `stock.setSelectionMode('single' | 'multiple', selectableCards?)` when entering a state where the player must choose; `'none'` when leaving (it clears the selection).
2. Read the choice through `stock.onSelectionChange = (selection, lastChange) => { ... }` or `stock.getSelection()`.
3. `stock.onCardClick = card => { ... }` fires according to `cardClickEventFilter` (default `'selectable'`: only selectable cards).
4. Narrow the eligible cards at any time with `stock.setSelectableCards(cards)`; call it with no argument to make all cards selectable again.
5. Programmatic changes: `selectCard`, `unselectCard`, `selectAll`, `unselectAll`.

---

## 4. bga-dice

Namespace `BgaDice`. Requires `bga-animations`. Same manager/stock design as `bga-cards`, with fewer stock classes and no counters. `T` is your die object type.

### 4.1 Exported names

| Kind | Names |
|---|---|
| Function | `sort` |
| Manager | `Manager<T>` |
| Stock classes | `DiceStock<T>` (abstract base), `LineStock`, `SlotStock` (extends `LineStock`), `ManualPositionStock`, `VoidStock` |
| Settings interfaces | `DiceManagerSettings`, `AutoPlaceSettings`, `DieStockSettings`, `AddDieSettings`, `RemoveDieSettings`, `RollDieSettings`, `LineStockSettings`, `SlotStockSettings`, `AddDieToSlotSettings`, `AddDieToVoidStockSettings` |
| Types | `DieAppearance<T>`, `SpriteColumn`, `DiceRenderer`, `DiceInput<T>`, `AnimatedRollEffect`, `DiceRollEffect`, `DiceSelectionMode`, `DieClickEventFilter`, `SortFunction<T>`, `SlotId` |

| Type | Definition | Notes |
|---|---|---|
| `DiceInput<T>` | `T[] \| Record<string \| number, T>` | Array or object keyed by id. |
| `DiceRenderer` | `'css' \| 'webgl'` | |
| `AnimatedRollEffect` | `'toss' \| 'spin' \| 'turn' \| 'rollIn' \| 'rollOutPauseAndBack'` | The individual effects are not described in the `.d.ts`. |
| `DiceRollEffect` | `AnimatedRollEffect \| 'none'` | |
| `DiceSelectionMode` | `'none' \| 'single' \| 'multiple'` | |
| `DieClickEventFilter` | `'selectable' \| 'stock-selectable' \| 'all'` | Same meaning as for cards: only selectable dice / any die when the stock is selectable / always. |
| `SpriteColumn` | `number \| readonly number[]` | |
| `SlotId` | `number \| string` | |
| `SortFunction<T>` | `(a: T, b: T) => number` | |

`BgaDice.sort<T>(...sortedFields: string[]): SortFunction<T>` works like `BgaCards.sort` (field names, `-` prefix for descending, values must be properly typed).

### 4.2 `DieAppearance<T>`

A union of three shapes, selected by `type`.

**`type: 'image'`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `image` | `string \| ((die: T) => string)` | required | Image URL, fixed or per die. |
| `rows?` | `number` | `1` | Number of horizontal strips in the image. |
| `row?` | `number \| ((die: T) => number)` | `0` | Zero-based strip, counted from the top. |
| `columns?` | `number` | the face count | Total number of tiles across the image. |
| `column?` | `SpriteColumn \| ((die: T) => SpriteColumn)` | `0` | Zero-based starting column, **or** an array with one zero-based column index per face. |

**`type: 'dots'`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `color?` | `string` | not stated | undocumented. |
| `dotColor?` | `string` | not stated | undocumented. |

**`type: 'numbers'`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `color?` | `string` | not stated | undocumented. |
| `values?` | `number[]` | 1 to the face count | One label per face. |
| `fontSize?` | `number` | not stated | Font size in px at the configured die size. |
| `fontFamily?` | `string` | not stated | undocumented. |
| `fontWeight?` | `string \| number` | not stated | undocumented. |
| `fontColor?` | `string` | not stated | undocumented. |

### 4.3 `Manager<T>`

```ts
new BgaDice.Manager<T>(settings: DiceManagerSettings<T>)
```

**`DiceManagerSettings<T>`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `animationManager` | `BgaAnimations.Manager` | **required** | The game's animation manager. |
| `renderer?` | `DiceRenderer` | CSS | WebGL requires an `appearance` and the optional renderer bundle. |
| `appearance?` | `DieAppearance<T> \| ((die: T) => DieAppearance<T>)` | not stated | Fixed or per-die appearance; used by both renderers. |
| `type?` | `string` | `` `${yourgamename}-dice` `` | Name of this kind of die; each manager needs a different one. The die element gets it as a class and each face gets `${type}-face-${number}`. |
| `faces?` | `number` | `6` | Number of faces. |
| `size?` | `number` | `50` | Die size in px. |
| `borderRadius?` | `number` | `5` for 6 faces, else `0` | Border radius in %. |
| `dieClickEventFilter?` | `DieClickEventFilter` | `'selectable'` | Which clicks reach `onDieClick`. |
| `getId?` | `(die: T) => string \| number` | `die.id` | Unique id per die. |
| `setupDieDiv?` | `(die: T, element: HTMLDivElement) => void` | none | Populate the die's main div (classes/dataset common to all faces). |
| `setupFaceDiv?` | `(die: T, element: HTMLDivElement, face: number) => void` | none | Populate one face div. `face` is **1-indexed**. |
| `getDieFace?` | `(die: T) => number` | `die.face` | The face currently shown. |
| `perspective?` | `number \| null` | `1000` (px) | Perspective effect on stock elements; can be overridden per stock. |
| `selectableDieClass?` | `string \| null` | `'bga-dice_selectable-die'` | Class of selectable dice. |
| `unselectableDieClass?` | `string \| null` | `'bga-dice_disabled-die'` | Class of unselectable dice. |
| `selectedDieClass?` | `string \| null` | `'bga-dice_selected-die'` | Class of selected dice. |
| `autoPlace?` | `AutoPlaceSettings<T>` | not stated | Options for `placeDie` / `placeDice`. |

`AutoPlaceSettings<T>`: `addSettings?: (die: T) => AddDieSettings | undefined` (used when a stock's `autoPlace` matches; `{ fromElement }` gives a slide-in) and `removeSettings?: (die: T) => RemoveDieSettings | undefined` (used when no stock matches; `{}` removes without error, `{ slideTo }` animates first).

| Member | Signature | Behaviour |
|---|---|---|
| `animationManager` | property: `BgaAnimations.Manager` | |
| `setRenderer` | `(renderer: DiceRenderer): Promise<boolean>` | Switches existing and future dice. Resolves `false` on WebGL failure or when a later request superseded this one. |
| `addStock` | `(stock: DiceStock<T>): void` | undocumented. |
| `getFaces` / `getSize` / `getBorderRadius` | `(): number` | undocumented getters of the settings. |
| `getDieClickEventFilter` | `(): DieClickEventFilter` | Default `'selectable'`. |
| `getId` | `(die: T): string \| number` | The die's id. |
| `getDieElementId` | `(die: T): string` | The DOM id of the die's element. |
| `getType` | `(): string` | The dice type: the setting or the default name. |
| `getDieFace` | `(die: T): number` | The die's face (`die.face` by default). |
| `createDieElement` | `(die: T): HTMLDivElement` | undocumented. |
| `getDieElement` | `(die: T): HTMLElement` | The element of an existing die. |
| `removeDie` | `(die: T, settings?: RemoveDieSettings): Promise<boolean>` | Removes a die. |
| `getDieStock` | `(die: T): DiceStock<T>` | The stock containing the die. |
| `updateDieInformations` | `(die: T, updateData?: boolean): void` | Updates the die's information; for changing the visible face. `updateData` is undocumented. |
| `getPerspective` | `(): number \| null` | Default perspective for all stocks. |
| `getSelectableDieClass` / `getUnselectableDieClass` / `getSelectedDieClass` | `(): string \| null` | The selection classes. |
| `placeDie` | `(die: T): Promise<boolean>` | Places the die according to the stocks' `autoPlace` predicates. |
| `placeDice` | `(dice: DiceInput<T>): Promise<Promise<boolean>[]>` | Same for several dice. |

Unlike `BgaCards.Manager`, there is no `removeStock` and dice stocks have no `remove()`.

### 4.4 `DiceStock<T>`: members shared by every dice stock

```ts
new XxxStock<T>(manager: Manager<T>, element: HTMLElement, settings?: DieStockSettings<T>)
```

`element` should be an empty HTML element.

**`DieStockSettings<T>`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `sort?` | `SortFunction<T>` | unset: no sorting, new dice at the end | Keeps the stock sorted. |
| `perspective?` | `number \| null` | `1000` (px) | Perspective for this stock. |
| `dieClickEventFilter?` | `DieClickEventFilter` | manager's | Per-stock override. |
| `selectableDieClass?` | `string \| null` | manager's | Per-stock override. |
| `unselectableDieClass?` | `string \| null` | manager's | Per-stock override. |
| `selectedDieClass?` | `string \| null` | manager's | Per-stock override. |
| `autoPlace?` | `(card: T) => boolean` | unset | Predicate for `manager.placeDie` (the parameter is named `card` in the `.d.ts`; it receives the die). |

**Callback properties**

| Property | Signature | Fired when |
|---|---|---|
| `onSelectionChange?` | `(selection: T[], lastChange: T \| null) => void` | The selection changes. |
| `onDieClick?` | `(die: T) => void` | A die is clicked (subject to the click event filter). |

There are no `onDieAdded` / `onDieRemoved` / count callbacks.

**Methods**

| Method | Signature | Behaviour |
|---|---|---|
| `getDice` | `(): T[]` | The dice in the stock. |
| `getElement` | `(): HTMLElement` | The stock's element. |
| `isEmpty` | `(): boolean` | Whether the stock is empty. |
| `contains` | `(die: T): boolean` | Whether the die is in the stock. |
| `getDieElement` | `(die: T): HTMLElement` | The element generated for a die of this stock. |
| `addDie` | `(die: T, settings?: AddDieSettings): Promise<boolean>` | Adds a die; resolves `true` if animated, `false` if not. |
| `addDice` | `(dice: DiceInput<T>, settings?: AddDieSettings, shift?: number \| boolean): Promise<boolean>` | Adds several dice. `shift` number: ms between each; `true`: chain the animations. |
| `removeDie` | `(die: T, settings?: RemoveDieSettings): void` | Removes a die from the stock. Returns **`void`**, not a promise. |
| `removeDice` | `(dice: DiceInput<T>, settings?: RemoveDieSettings): void` | Removes several dice. `void`. |
| `removeAll` | `(settings?: RemoveDieSettings): void` | Removes all dice. `void`. |
| `dieRemoved` | `(die: T): void` | Notifies the stock that a die left it. |
| `setSelectionMode` | `(selectionMode: DiceSelectionMode, selectableDice?: DiceInput<T>): void` | `'none'` unselects all. `selectableDice`: all when omitted; calls `setSelectableDice`. |
| `setSelectableDice` | `(selectableDice?: DiceInput<T>): void` | Sets the selectable class per die; all when omitted. |
| `getSelection` | `(): T[]` | The selected dice. |
| `isSelectable` | `(die: T): boolean` | Whether the die is selectable. |
| `isSelected` | `(die: T): boolean` | Whether the die is selected (the comment is a copy/paste of `getSelection`'s). |
| `selectDie` / `unselectDie` | `(die: T, silent?: boolean): void` | Selects / unselects a die. `silent` undocumented. |
| `selectAll` / `unselectAll` | `(silent?: boolean): void` | Selects / unselects all dice. |
| `getCardClickEventFilter` | `(): DieClickEventFilter` | The die click filter (yes, the method is named `getCardClickEventFilter` in the dice library). |
| `getSelectableDieClass` / `getUnselectableDieClass` / `getSelectedDieClass` | `(): string \| null` | Stock value, else the manager's. |
| `removeSelectionClasses` | `(die: T): void` | undocumented. |
| `removeSelectionClassesFromElement` | `(dieElement: HTMLElement): void` | undocumented. |
| `rollDie` | `(die: T, settings?: RollDieSettings): Promise<void>` | Starts the roll animation of one die. Change the die's face just before rolling. |
| `rollDice` | `(dice: DiceInput<T>, settings?: RollDieSettings): Promise<void>` | Rolls all the given dice in parallel; resolves when every roll is finished. |
| `shouldPlaceDie` | `(die: T): boolean` | Result of this stock's `autoPlace` predicate. |

There is no `getSelectionMode`, `setSort` or `getCardCount` equivalent on dice stocks.

**`AddDieSettings`** extends `BgaAnimations.SlideAnimationSettings` (so `duration`, `bump`, etc. are accepted):

| Field | Type | Default | Meaning |
|---|---|---|---|
| `fromStock?` | `DiceStock<any>` | not stated | Stock to take the die from; it is removed from it automatically. |
| `fromElement?` | `HTMLElement` | not stated | Element the die moves from. |
| `forceToElement?` | `HTMLElement` | not stated | undocumented. |
| `index?` | `number` | end of the list | Insert position. Do not use with `sort`. |
| `selectable?` | `boolean` | `true` | Whether the die is selectable; ignored when the stock is not selectable. |
| `fadeIn?` | `boolean` | not stated | Fade-in when it comes from an invisible or abstract element. |

**`RemoveDieSettings`**: `slideTo?: HTMLElement`, `fadeOut?: boolean` (both undocumented).

**`RollDieSettings`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `effect?` | `DiceRollEffect` | `'rollOutPauseAndBack'` | The roll effect; `'none'` for no animation. |
| `duration` | `number \| number[]` | `1000` | A fixed duration, or an array of two values for a random duration between them. Declared **without `?`**: when you pass a settings object, TypeScript requires `duration` even though a default is documented. |

Protected: `canAddDie`, `addExistingDieElement`, `addUnexistingDieElement`, `animationFromElement`, `getNewDieIndex`, `addDieElementToParent`, `setSelectableDie`, `bindClick`, `dieClick`, `getRand`, `getRollAnimation`, `addRollEffectToDieElement`.

### 4.5 Dice stock classes

| Class | Constructor | Notes |
|---|---|---|
| `LineStock<T>` | `(manager, element, settings?: LineStockSettings<T>)` | Basic flex list of dice. |
| `SlotStock<T>` (extends `LineStock`) | `(manager, element, settings: SlotStockSettings<T>)` | Fixed slots, some possibly empty. |
| `ManualPositionStock<T>` | `(manager, element, settings: DieStockSettings<T>, updateDisplay: (element: HTMLElement, dice: T[], lastDie: T, stock: ManualPositionStock<T>) => any)` | You position the dice. Overrides `addDie` and `dieRemoved`. |
| `VoidStock<T>` | `(manager, element)` | Sink for dice. **No settings parameter.** |

`LineStockSettings<T>` = `DieStockSettings<T>` plus:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `wrap?` | `'wrap' \| 'nowrap'` | `'wrap'` | Wrap when needed. |
| `direction?` | `'row' \| 'column'` | `'row'` | Line direction. |
| `center?` | `boolean` | `true` | Centre the line. |
| `gap?` | `string` | `'8px'` | CSS gap between dice. |

`SlotStockSettings<T>` = `LineStockSettings<T>` plus:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `slotsIds` | `SlotId[]` | **required** | Ids of the slots. |
| `slotClasses?` | `string[]` | not stated | Classes applied to each slot. |
| `mapDieToSlot?` | `(die: T) => SlotId` | not stated | Automatic slot for a die. Optional here (in `bga-cards` the equivalent `mapCardToSlot` is required). |

`SlotStock` methods:

| Method | Signature | Behaviour |
|---|---|---|
| `addDie` | `(die: T, settings?: AddDieToSlotSettings): Promise<boolean>` | `AddDieToSlotSettings` = `AddDieSettings` + `slot?: SlotId`. |
| `setSlotsIds` | `(slotsIds: SlotId[]): void` | Replaces the slots; **empties the stock** first. |
| `swapDice` | `(dice: DiceInput<T>, settings?: AddDieSettings): Promise<any>` | Swaps dice inside the slot stock. |

Dice `SlotStock` has no slot selection, `addSlotsIds`, `removeSlot` or `getSlotsIds` (those exist only in `bga-cards`).

`VoidStock` methods:

| Method | Signature | Behaviour |
|---|---|---|
| `addDie` | `(die: T, settings?: AddDieToVoidStockSettings): Promise<boolean>` | `AddDieToVoidStockSettings` = `AddDieSettings` + `remove?: boolean` (default `true`; `false` keeps the die so it can be animated on to another stock). |
| `addDice` | `(dice: DiceInput<T>, settings?: AddDieToVoidStockSettings, shift?: number \| boolean): Promise<boolean>` | Same for several dice. |

---

## 5. bga-zoom

Namespace `BgaZoom`. One class: `Manager`.

```ts
new BgaZoom.Manager(settings: ZoomManagerSettings)
```

The constructor puts `settings.element` inside a zoom wrapper and creates the zoom controls.

**`ZoomManagerSettings`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `element` | `HTMLElement` | **required** | The element to zoom. |
| `defaultZoom?` | `number` | not stated | Zoom used at setup. Ignored when a zoom is stored in localStorage. |
| `localStorageZoomKey?` | `string` | unset: no storage | localStorage key used to persist the zoom level. |
| `zoomLevels?` | `number[]` | `[0.25, 0.375, 0.5, 0.625, 0.75, 0.875, 1]` | Levels stepped through by `zoomIn` / `zoomOut`. |
| `zoomControls?` | `ZoomControls` | see below | Options of the buttons. |
| `autoZoom?` | `AutoZoomSettings` | unset: no auto zoom | When given, the zoom changes automatically **whenever the window width changes**, so that `expectedWidth` fits in the rescaled element. |
| `onZoomChange?` | `(zoom: number) => void` | none | Called when the zoom changes. |
| `onDimensionsChange?` | `(zoom: number) => void` | none | Called when the element's dimensions change, and after a zoom change. Can fire very often: debounce your handler. |
| `throttleTime?` | `number` | `100` | Throttle in ms for resize events. |

**`ZoomControls`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `visible?` | `boolean` | `true` | Show the default zoom buttons. |
| `position?` | `'top-start' \| 'top-end'` | `'top-end'` | Button position. "Start" is the left side in left-to-right layouts. |
| `color?` | `string[] \| string` | `['black', 'rgb(229, 231, 235)']` | A single string: that colour whatever the theme. An array: `[light theme colour, dark theme colour]`. Choose colours that contrast with the page background (dark for the light theme, light for the dark theme). |
| `customZoomInElement?` | `(element: HTMLButtonElement) => void` | none | Customises the zoom-in button (classes, inline style, inner HTML). When set, the default icon and `color` are ignored. |
| `customZoomOutElement?` | `(element: HTMLButtonElement) => void` | none | Same for the zoom-out button. |

**`AutoZoomSettings`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `expectedWidth` | `number` | **required** | The width that should be available. |
| `minZoomLevel?` | `number` | not stated | Lowest zoom level the auto zoom may choose. |

**Manager members**

| Member | Signature | Behaviour |
|---|---|---|
| `zoom` | getter: `number` | Current zoom level. |
| `zoomLevels` | getter: `number[]` | Current zoom levels. |
| `setZoom` | `(zoom?: number): void` | Sets the zoom level. Ideally a value from `zoomLevels`. |
| `setZoomLevels` | `(zoomLevels: number[], newZoom?: number): void` | Replaces the available levels. `newZoom` given: zoom is set to it; omitted: zoom becomes the **last** element of the new array. |
| `zoomIn` | `(): void` | Same as clicking the zoom-in button. |
| `zoomOut` | `(): void` | Same as clicking the zoom-out button. |
| `setZoomControlsColor` | `(color: string \| string[] \| undefined \| null): void` | Changes the colour of the buttons. |
| `manualHeightUpdate` | `(): void` | For browsers without ResizeObserver: call it each time the table height changes. Ignored on recent browsers (Safari 13.1 and later). |

Protected: `settings`, `zoomOrDimensionChanged()`, `initZoomControls(settings)`, `wrapElement(wrapper, element)`, and the fields `wrapper`, `zoomControls`, `zoomOutButton`, `zoomInButton`, `throttleTime`.

```js
this.zoomManager = new BgaZoom.Manager({
    element: document.getElementById('full-table'),
    localStorageZoomKey: 'mygamename-zoom',
    zoomControls: { color: ['black', 'white'], position: 'top-end' },
    autoZoom: { expectedWidth: 1200, minZoomLevel: 0.375 },
    onZoomChange: zoom => { /* e.g. re-measure something */ },
});
```

---

## 6. bga-autofit

Namespace `BgaAutofit`. One function, no class.

```ts
BgaAutofit.init(settings?: AutofitWithObserverSettings): void
```

Auto-scales the content of elements having the class `bga-autofit`. Those elements should have a fixed width and height.

| Field | Type | Default | Meaning |
|---|---|---|---|
| `scaleStep?` | `number` | `0.05` | undocumented beyond its default. |
| `minScale?` | `number` | `0.1` | undocumented beyond its default. |
| `rootElement?` | `HTMLElement` | not stated | undocumented. |

(`AutofitSettings` holds `scaleStep` and `minScale`; `AutofitWithObserverSettings` extends it with `rootElement`.)

```js
BgaAutofit.init();                       // defaults
BgaAutofit.init({ minScale: 0.4 });      // do not shrink below 40 %
```

---

## 7. bga-score-sheet

Namespace `BgaScoreSheet`. One class: `ScoreSheet`.

```ts
new BgaScoreSheet.ScoreSheet(element: HTMLElement, settings: ScoreSheetSettings)
```

Creates the score sheet in an empty element. The sheet is **not visible** at creation unless `settings.scores` is given.

**Data types**

| Type | Definition | Notes |
|---|---|---|
| `PlayerScore` | `{ [property: string]: number \| string }` | One player's scores: entry `property` => score. |
| `PlayerScores` | `{ [playerId: number]: PlayerScore }` | Keyed by player id. |
| `Player` | `{ name: string; color: string }` | A column header. `color`: a CSS colour, or a BGA colour (hex without the `#`). |

**`ScoreSheetSettings`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `players` | `{ [playerId: number]: Player }` | **required** | The players, one per score column. May be `gamedatas.players`, an automa, or a mix. |
| `entries` | `Entry[]` | **required** | The score lines. |
| `scores?` | `PlayerScores` | unset | Scores to show immediately. Fill it only when the game has already ended. |
| `classes?` | `string` | not stated | Classes on the sheet, e.g. to set a background image of the real score pad. |
| `direction?` | `'vertical' \| 'horizontal'` | `'vertical'` | `'vertical'`: a column per player, entries on rows. `'horizontal'`: a row per player, entries on columns. |
| `skipButton?` | `SkipButton` | unset: no button | A Skip button, visible only while the animation runs. |
| `onScoreDisplayed?` | `(property: string, playerId: number, score: number \| string) => any` | none | Called each time a score cell is filled; e.g. update the panel score when `property === 'total'`. |
| `left?` | `number` | not stated | Left margin where the table starts (usually only to match a background image). |
| `top?` | `number` | not stated | Top margin where the table starts. |
| `playerNameWidth?` | `number` | not stated | Width of the player-name cells. |
| `playerNameHeight?` | `number` | not stated | Height of the player-name cells. |
| `entryLabelWidth?` | `number` | not stated | Width of the entry-label cells. |
| `entryLabelHeight?` | `number` | not stated | Height of the entry-label cells. |
| `animationsActive?` | `(() => boolean) \| boolean` | not stated | Whether animations are active. |

**`Entry`** (one score line)

| Field | Type | Meaning |
|---|---|---|
| `property` | `string` (required) | The key read in each player's `PlayerScore`. |
| `label?` | `string` | Label displayed. |
| `title?` | `string` | Tooltip (e.g. when the label is a picture in the background). |
| `width?` | `number` | Width override of this entry (for `direction: 'horizontal'`). |
| `height?` | `number` | Height override of this entry (for `direction: 'vertical'`). |
| `labelClasses?` | `string` | Classes on the label cell. |
| `scoresClasses?` | `string` | Classes on this line's score cells (e.g. bold total). |

**`SkipButton`**: `label: string` (required; e.g. `'>>'` or `_('Skip')`), `classes?: string` (e.g. `'bgabutton bgabutton_blue'`).

**`AnimationSettings`** (second argument of `setScores`)

| Field | Type | Default | Meaning |
|---|---|---|---|
| `duration?` | `number` | `800` | Duration in ms of each cell reveal. Ignored when animations are not active. |
| `order?` | `'per-full-line' \| 'per-line' \| 'per-player'` | `'per-player'` | `'per-full-line'`: entries one by one, the whole line at once. `'per-line'`: entries one by one, filling each player in turn. `'per-player'`: players one by one, filling each entry in turn. |
| `startBy?` | `number` | not stated | Player id to start with (ignored with `'per-full-line'`). Recommended: the current player's id, so everyone sees their own score first. Ignored for spectators. |

**Methods**

| Method | Signature | Behaviour |
|---|---|---|
| `setScores` | `(playerScores: PlayerScores, animationSettings?: AnimationSettings): Promise<void>` | Starts the animated reveal and makes the sheet visible. The comment says to pass `null` as `animationSettings` for no animation (the declared type does not include `null`). |
| `setScore` | `(playerId: number, property: string, score: number \| string): void` | Sets one cell and triggers `onScoreDisplayed` if needed. |
| `skipAnimations` | `(): void` | Skips the running animations (what the Skip button does). |
| `setVisible` | `(visible?: boolean): void` | Shows or hides the sheet. |
| `animationsActive` | `(): boolean` | undocumented. |
| `wait` | `(delay: number): Promise<void>` | Resolves after `delay` ms. |

Protected: `createCornerCell`, `createPlayerCell`, `createLabelCell`, `createScoreCell`, `buildTable`, fields `element`, `settings`, `animationDuration`.

---

## 8. bga-jump-to

Namespace `BgaJumpTo`. Two classes (`Entry`, `Manager`) and one function (`BgaPlayerEntries`). The types `Bga` and `Player` used in the signatures are not declared in this `.d.ts`; they come from the framework's own typings.

### `Entry`

```ts
new BgaJumpTo.Entry(label: string, target: string | HTMLElement, settings?: JumpToEntrySettings)
```

| Property | Type | Meaning |
|---|---|---|
| `label` | `string` | Label shown on the entry (for players: the player name). |
| `target` | `string \| HTMLElement` | Element, or its id, scrolled into view on click. |
| `settings?` | `JumpToEntrySettings` | Look of the link. Recommended: `color` and `backgroundImage`. |

**`JumpToEntrySettings`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `color?` | `string` | not stated | Border colour: usually the player colour, or the board's main colour. |
| `backgroundImage?` | `string` | not stated | Background image: usually the player avatar, or a picture of the board. |
| `backgroundSize?` | `string` | `contain` | CSS background size. |
| `backgroundPosition?` | `string` | `center center` | CSS background position. |
| `backgroundRepeat?` | `string` | `no-repeat` | CSS background repeat. |
| `classes?` | `string` | not stated | Classes added to the element. |
| `id?` | `string` | not stated | Id given to the element. |
| `html?` | `string` | not stated | HTML inserted inside the element. |

### `BgaPlayerEntries`

```ts
BgaJumpTo.BgaPlayerEntries(bga: Bga, settings?: BgaPlayerEntriesSettings): Entry[]
```

Maps the players of `bga.gameui.gamedatas.players` to entries, sorted by player order. `bga` is the game's `this.bga`.

| Field | Type | Default | Meaning |
|---|---|---|---|
| `playerOrder?` | `number[]` | `bga.gameui.gamedatas.playerorder` | Ordered player ids. |
| `entryTarget?` | `(playerId: number, player: Player) => string \| HTMLElement` | `` `player-table-${playerId}` `` | Target for a player. |
| `entrySettings?` | `(playerId: number, player: Player) => JumpToEntrySettings` | player colour + player avatar as `backgroundImage` | Entry settings for a player. The result is **merged** over the defaults: return only the fields you want to change. |

### `Manager`

```ts
new BgaJumpTo.Manager(settings: JumpToSettings)
```

**`JumpToSettings`**

| Field | Type | Default | Meaning |
|---|---|---|---|
| `entries` | `Entry[]` | **required** (comment: default empty) | The menu entries: usually the table(s), then the players (real or fake). Should follow the display order of the game area. |
| `localStorageFoldedKey?` | `string` | unset: no storage | localStorage key persisting the folded state. |
| `defaultFolded?` | `boolean` | `false` (controls visible) | Whether the controls start folded. |
| `element?` | `HTMLElement` | `#game_play_area_wrap` | Element the controls are attached to. |

| Method | Signature | Behaviour |
|---|---|---|
| `jumpToggle` | `(force?: boolean \| undefined): void` | undocumented (by its name and parameter, toggles or forces the folded state). |

---

## 9. Usage examples

Written for this guide from the signatures above; not copied from BGA and not yet run. Player ids/numbers and `gamedatas` field names are illustrative.

### 9.1 Card game: hand, table, deck, discard

```js
/** @type {typeof globalThis.BgaAnimations} */
const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
/** @type {typeof globalThis.BgaCards} */
const BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');

export class Game {
    setup(gamedatas) {
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
            <div id="piles"><div id="deck"></div><div id="discard"></div></div>
            <div id="table"></div>
            <div id="my-hand"></div>`);

        this.animationManager = new BgaAnimations.Manager({
            animationsActive: () => this.bga.gameui.bgaAnimationsActive(),
        });

        this.cardsManager = new BgaCards.Manager({
            animationManager: this.animationManager,
            type: 'mygame-card',
            cardWidth: 100,                       // required
            cardHeight: 140,                      // required
            cardBorderRadius: '8px',
            getId: card => card.id,
            isCardVisible: card => Boolean(card.type),   // hidden cards arrive with only an id
            setupFrontDiv: (card, div) => {
                div.dataset.suit = card.type;
                div.dataset.value = card.type_arg;
            },
            // back: style `.mygame-card-back` in CSS
        });

        const numeric = card => ({ ...card, type: Number(card.type), type_arg: Number(card.type_arg) });

        // Hand: sorted by suit then value, overlapping fan
        this.hand = new BgaCards.HandStock(this.cardsManager, document.getElementById('my-hand'), {
            sort: BgaCards.sort('type', 'type_arg'),
            cardOverlap: 30,
            emptyHandMessage: _('Your hand is empty'),
        });
        this.hand.addCards(Object.values(gamedatas.hand).map(numeric));

        // Table: one slot per player
        const playerIds = Object.keys(gamedatas.players).map(Number);
        this.table = new BgaCards.SlotStock(this.cardsManager, document.getElementById('table'), {
            slotsIds: playerIds,
            mapCardToSlot: card => Number(card.location_arg),
            gap: '16px',
        });
        this.table.addCards(Object.values(gamedatas.table).map(numeric));

        // Deck: only a count and a fake top card
        this.deck = new BgaCards.Deck(this.cardsManager, document.getElementById('deck'), {
            cardNumber: gamedatas.deckCount,
            counter: { position: 'bottom', extraClasses: 'round' },
        });

        // Discard pile: visible, slightly messy
        this.discard = new BgaCards.DiscardDeck(this.cardsManager, document.getElementById('discard'), {
            maxRotation: 8,
        });
        this.discard.addCards(Object.values(gamedatas.discard).map(numeric));

        this.hand.onSelectionChange = (selection, lastChange) => {
            if (selection.length === 1) {
                this.bga.actions.performAction('actPlayCard', { cardId: selection[0].id });
            }
        };
    }

    onEnteringState(stateName, args) {
        if (stateName === 'PlayerTurn' && this.bga.players.isCurrentPlayerActive()) {
            const playable = this.hand.getCards().filter(c => args.args.playableIds.includes(Number(c.id)));
            this.hand.setSelectionMode('single', playable);
        }
    }

    onLeavingState(stateName) {
        if (stateName === 'PlayerTurn') this.hand.setSelectionMode('none');
    }

    // A player plays a card to their slot on the table
    async notif_cardPlayed(args) {
        const card = { ...args.card, type: Number(args.card.type), type_arg: Number(args.card.type_arg) };
        if (this.hand.contains(card)) {
            await this.table.addCard(card, { fromStock: this.hand, slot: args.playerId });
        } else {
            // opponent: slide in from their panel
            const panel = this.bga.playerPanels.getElementByNo(args.playerNo);
            await this.table.addCard(card, { fromElement: panel, slot: args.playerId });
        }
        this.table.setLastPlayedCards([card]);
    }

    // I draw a card (private notification carrying the card)
    async notif_cardDrawn(args) {
        const card = { ...args.card, type: Number(args.card.type), type_arg: Number(args.card.type_arg) };
        await this.hand.addCard(card, { fromElement: this.deck.getElement(), initialSide: 'back', finalSide: 'front' });
        await this.deck.setCardNumber(args.deckCount);
    }

    // The trick goes to the discard pile, one card every 100 ms
    async notif_trickDiscarded(args) {
        await this.discard.addCards(this.table.getCards(), undefined, 100);
    }

    // Discard is shuffled back into the deck
    async notif_reshuffle(args) {
        await this.discard.removeAll({ slideTo: this.deck.getElement() });
        await this.deck.setCardNumber(args.deckCount);
        await this.deck.shuffle();
    }
}
```

Points to notice:

- `cardWidth` and `cardHeight` are required by the type.
- Values are converted to numbers before reaching a sorted stock.
- `setSelectionMode` is synchronous; the adds are promises. `await` the adds before making cards selectable.
- `HandStock`, `SlotStock` and `Deck` require a settings object; `LineStock` and `DiscardDeck` do not.

### 9.2 Dice roll

```js
/** @type {typeof globalThis.BgaDice} */
const BgaDice = await globalThis.importEsmLib('bga-dice', '1.x');

// in setup (after creating this.animationManager)
this.diceManager = new BgaDice.Manager({
    animationManager: this.animationManager,
    type: 'mygame-d6',
    faces: 6,
    size: 60,
    appearance: { type: 'dots', color: 'white', dotColor: 'black' },
    getId: die => die.id,
    getDieFace: die => Number(die.face),
});
this.rolled = new BgaDice.LineStock(this.diceManager, document.getElementById('rolled-dice'), { gap: '12px' });
this.kept = new BgaDice.LineStock(this.diceManager, document.getElementById('kept-dice'), { wrap: 'nowrap' });
this.rolled.addDice(gamedatas.rolledDice);     // [{ id: 1, face: 3 }, ...] or an object keyed by id
this.kept.addDice(gamedatas.keptDice);

this.rolled.onSelectionChange = (selection, lastChange) => {
    this.selectedDieIds = selection.map(die => die.id);
};

// server rolled: args.dice carries the same ids with their new faces
async notif_diceRolled(args) {
    await this.rolled.rollDice(args.dice, { effect: 'toss', duration: [800, 1200] });
}

// let the active player choose dice to keep
enterKeepState() { this.rolled.setSelectionMode('multiple'); }
leaveKeepState() { this.rolled.setSelectionMode('none'); }

async notif_diceKept(args) {
    await this.kept.addDice(args.dice, { fromStock: this.rolled });
}
```

`rollDice` only animates: the faces come from the server. `duration` must be present whenever a roll settings object is passed in TypeScript.

### 9.3 Moving a token with bga-animations

```js
// Move a pawn to another board space (containers, not coordinates)
async notif_pawnMoved(args) {
    const pawn = document.getElementById(`pawn-${args.playerNo}`);
    const space = document.getElementById(`space-${args.spaceId}`);
    await this.animationManager.slideAndAttach(pawn, space, { duration: 600, bump: 1.4 });
}

// A new token appears on a space, coming from the player's panel
async notif_tokenGained(args) {
    const space = document.getElementById(`space-${args.spaceId}`);
    space.insertAdjacentHTML('beforeend', `<div id="token-${args.tokenId}" class="token"></div>`);
    const token = document.getElementById(`token-${args.tokenId}`);          // already attached at its destination
    await this.animationManager.fadeIn(token, this.bga.playerPanels.getElementByNo(args.playerNo));
}

// A token leaves the board towards the player's panel and is destroyed
async notif_tokenSpent(args) {
    const token = document.getElementById(`token-${args.tokenId}`);
    await this.animationManager.fadeOutAndDestroy(token, this.bga.playerPanels.getElementByNo(args.playerNo));
}

// Two tokens swap places
async notif_tokensSwapped(args) {
    await this.animationManager.swap([
        document.getElementById(`token-${args.tokenA}`),
        document.getElementById(`token-${args.tokenB}`),
    ]);
}

// Show the pawn in the middle of the screen, pause, then send it to its space, then a floating score
async notif_pawnScored(args) {
    const pawn = document.getElementById(`pawn-${args.playerNo}`);
    const space = document.getElementById(`space-${args.spaceId}`);
    await this.animationManager.playSequentially([
        () => this.animationManager.slideToScreenCenterAndAttach(pawn, space, { innerPause: 400 }),
        () => this.animationManager.displayScoring(space, args.points, args.playerColor),
    ]);
}

// Several pawns leave one after another, 150 ms apart
async notif_pawnsReturned(args) {
    const home = document.getElementById('pawn-reserve');
    await this.animationManager.playInterval(
        args.pawnIds.map(id => () => this.animationManager.slideAndAttach(document.getElementById(`pawn-${id}`), home)),
        150,
    );
}
```

`slideIn`, `slideInFromDelta` and `fadeIn` animate an element that is **already** in its final place; `slideAndAttach` moves an element that is still in its old place.

---

## 10. Oddities in the definition files

Things that look like slips in the `.d.ts`. Follow the declared types; test where the comment and the name disagree.

| Where | Oddity |
|---|---|
| `BgaCards.CardCounterSettings.hideWhenEmpty` | Comment says "Show the counter when empty. Default true." The name says the opposite. |
| `BgaCards.CardStockSettings.sort` comment | Mentions `sortFunction('type', '-type_arg')`; the exported helper is `sort`. Same in `BgaDice`. |
| `BgaCards.AllVisibleDeckSettings.shift` / `verticalShift` / `horizontalShift` | Typed `string`, documented "default 3" with no unit. |
| `BgaCards.Manager.placeCards`, `BgaDice.Manager.placeDice` | Return `Promise<Promise<boolean>[]>`: awaiting the call gives an array of promises (use `Promise.all` on it to wait for the animations). |
| `BgaCards.AddCardToGridSettings.coordinates` | Required, although `GridStockSettings.mapCardToCoordinates` exists for automatic placement. |
| `BgaCards.ScrollableStock` constructor comment | Calls the settings a `SlotStockSettings` object; the type is `ScrollableStockSettings`. |
| `BgaCards.DeckSettings.autoUpdateCardNumber` | No default stated, while the same field on `AddCardSettings` / `RemoveCardSettings` says default `true`. |
| `BgaDice.DiceStock.getCardClickEventFilter` | Dice method with "Card" in its name. The manager's is `getDieClickEventFilter`. |
| `BgaDice.RollDieSettings.duration` | Required in the type despite "Default 1000". |
| `BgaDice.DiceStock.removeDie` / `removeDice` / `removeAll` | Return `void`, whereas `BgaDice.Manager.removeDie` and all the `bga-cards` removals return `Promise<boolean>`. |
| `BgaDice.DieStockSettings.autoPlace` | Parameter named `card`; comments talk about cards (copied from `bga-cards`). |
| `BgaDice.VoidStock` constructor | Takes no settings, unlike `BgaCards.VoidStock`. |
| `BgaAnimations.AnimationManagerSettings` placeholders | Comments give the defaults as 'shrinking' / 'growing'; the accepted values are `'shrink'` / `'grow'`. |
| `BgaScoreSheet.ScoreSheet.setScores` | Comment allows `null` for `animationSettings`; the type is `AnimationSettings \| undefined`. |
| `BgaJumpTo.JumpToSettings.entries` | Required in the type, comment says "Default (empty)". |
| `BgaZoom.ZoomControls.position` comment | "Start is left for LTR and right for LTR" (second one presumably RTL). |
