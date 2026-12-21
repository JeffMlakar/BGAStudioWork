# BGA Studio Cookbook (recipes, reorganised by topic)

Condensed and rewritten from the community Cookbook wiki page, cross-checked against the current
official docs where they overlap. Each recipe gives: **Problem**, **Approach**, a short **Sketch**,
and a **Status** line:

- `CURRENT` - still the right way with the modern framework (`modules/php/Game.php`, `modules/js/Game.js`, `this.bga.*`).
- `LEGACY` - written for the old layout (`ggg.js`, `.tpl`, `.view.php`, `.action.php`, dojo). Works in old games; do not use in a new game.
- `SUPERSEDED` - the framework now offers something that makes the recipe unnecessary.
- `HACK` - relies on undocumented internals; may break.

`ggg` in the wiki means "your game name". Code sketches are illustrative; API names are exactly as
documented, everything else (helper names, ids) is made up for the example.

## Table of contents

1. [DOM and layout](#1-dom-and-layout)
2. [Animation and scrolling](#2-animation-and-scrolling)
3. [Images, sprites and assets](#3-images-sprites-and-assets)
4. [Shadows and highlighting](#4-shadows-and-highlighting)
5. [Tooltips](#5-tooltips)
6. [Logs and log injection](#6-logs-and-log-injection)
7. [Database design patterns](#7-database-design-patterns)
8. [Game element recipes (resource, meeple, die, card, hex, tetris tile, track)](#8-game-element-recipes)
9. [Player panels](#9-player-panels)
10. [State / args patterns and CSS state classes](#10-state--args-patterns-and-css-state-classes)
11. [Multi-step interactions and client states](#11-multi-step-interactions-and-client-states)
12. [Action stacks](#12-action-stacks)
13. [Out-of-turn actions](#13-out-of-turn-actions)
14. [Undo](#14-undo)
15. [Errors, versioning and deploy safety](#15-errors-versioning-and-deploy-safety)
16. [PHP patterns (setup, player order, scoring, migration tooling)](#16-php-patterns)
17. [Client storage](#17-client-storage)
18. [Algorithms](#18-algorithms)
19. [Code organisation pointers](#19-code-organisation-pointers)
20. [Unclear / verify](#20-unclear--verify)
21. [Sources](#sources)

---

## 1. DOM and layout

### 1.1 Create pieces dynamically

- **Problem:** pieces appear/disappear during the game; you need to create their DOM on demand.
- **Approach:** build an HTML string with a JS template literal and insert it into the target container. Give every piece a unique, meaningful id that maps 1:1 to the server-side id, and separate classes for kind / colour / index so groups can be styled together.
- **Status:** `CURRENT` (this is the standard approach now that `.tpl` files are gone).

```js
// modules/js/Game.js
createMeeple(color, n, parentId) {
  const html = `<div id="meeple_${color}_${n}" class="meeple ${color} n${n}"></div>`;
  document.getElementById(parentId).insertAdjacentHTML('beforeend', html);
}
```

The root container for game DOM is `this.bga.gameArea.getElement()` (legacy name: `this.getGameAreaElement()`).

### 1.2 Create all pieces statically in the template

- **Problem:** you want all pieces to exist from page load so JS only moves them.
- **Approach (wiki):** declare every piece in `ggg_ggg.tpl` with unique ids, style only through CSS classes (no inline style), and let CSS lay out each zone (for example `.home .meeple { display: inline-block; }`). Because the player id is not known in a static template, player-specific ids use a colour key (English colour name, 6-char hex, or a colour number). Use `dojo.clone` for temporary look-alikes; use a template generator for repetitive grids but inject styles through CSS, not inline.
- **Consequences stated by the wiki:** with this model you cannot use the ready-made `Stock` / `Zone` components, and the default slide animations leave inline styles behind, so you need adapted animation helpers.
- **Status:** `LEGACY` - `.tpl` and `.view.php` are no longer generated for new projects. The same *rules* (unique meaningful ids, class-per-attribute, no inline styling, CSS-driven zone layout) still apply; just emit the same markup from JS in `setup()`.

```js
// Modern equivalent of a static template: emit once in setup()
this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
  <div id="home_red" class="home home_red">
    <div id="meeple_red_1" class="meeple red n1"></div>
    <div id="meeple_red_2" class="meeple red n2"></div>
  </div>`);
```

```css
.meeple     { width: 32px; height: 39px; background-image: url(img/meeples.png); background-size: 352px; }
.meeple.red { background-position: 30% 0%; }
.home .meeple { display: inline-block; }
```

### 1.3 Scale elements with `em`

- **Problem:** the same piece must appear at different sizes in different zones.
- **Approach:** size pieces in `em` and change only `font-size` per zone. (From the "I wish I knew" list.)
- **Status:** `CURRENT`.

```css
.meeple { width: 2em; height: 2.5em; font-size: 20px; }
.player-board .meeple { font-size: 12px; }   /* same piece, smaller */
```

---

## 2. Animation and scrolling

### 2.1 Scroll an element into view (replay-safe)

- **Problem:** bring a node on screen after something happens, without breaking fast replay / archive mode.
- **Approach:** do nothing while notifications are being replayed instantly or while setup is running; in replay-from mode scroll immediately without smoothing; otherwise smooth-scroll after an optional delay.
- **Status:** `CURRENT` idea; the flags are legacy. `this.instantaneousMode` is replaced by `this.bga.gameui.bgaAnimationsActive()` with **reversed** meaning (true = animations should play). `this.inSetup` and the global `g_replayFrom` are used by the wiki recipe as-is.

```js
scrollIntoViewAfter(node, delay = 0) {
  if (!this.bga.gameui.bgaAnimationsActive() || this.inSetup) return;   // skip in instant mode / setup
  const el = typeof node === 'string' ? document.getElementById(node) : node;
  if (typeof g_replayFrom !== 'undefined') { el.scrollIntoView(); return; }
  setTimeout(() => el.scrollIntoView({ behavior: 'smooth', block: 'center' }), delay);
}
```

### 2.2 Moving pieces

The Cookbook itself has no slide recipe any more; it points at the animation libraries. Related community pens (see `tooling-and-migration.md`, code sharing section):

- "Phantom" move: clone the piece onto an over-surface and animate the clone; robust when ancestors have CSS `transform` (scale/rotate).
- Direct positional move without requiring `position: absolute` before/after (helpers named `slideToObjectRelative`, `attachToNewObjectNoDestroy` in the pen).
- **Status:** `SUPERSEDED` for most uses by the official BgaAnimations / BgaCards libraries; legacy dojo animations can be awaited with `await this.bgaPlayDojoAnimation(dojoAnim)`.

---

## 3. Images, sprites and assets

### 3.1 Get an image URL from JS

- **Problem:** you need the real URL of a file in your `img/` folder.
- **Approach:** `this.bga.images.getImgUrl(fileName)`.
- **Status:** `CURRENT`.

```js
const tag = `<img src="${this.bga.images.getImgUrl('cards.jpg')}" alt="">`;
```

### 3.2 High-definition ("@2x") graphics

- **Problem:** sharp art on high-DPI screens without making everyone download the large files.
- **Approach:** ship two files, the normal one and one exactly twice as large named with `@2x` before the extension. In CSS, fix `background-size` to the normal dimensions and swap the image inside a high-DPI media query. In `setup()`, tell the preloader to skip whichever version this device will not use - using the *same* media query.
- **Status:** `CURRENT`.

```css
.piece { background-image: url('img/pieces.png'); background-size: 240px 320px; }
@media (-webkit-min-device-pixel-ratio: 2), (min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
  .piece { background-image: url('img/pieces@2x.png'); }
}
```

```js
const hiDpi = '(-webkit-min-device-pixel-ratio: 2), (min-device-pixel-ratio: 2), (min-resolution: 192dpi)';
if (window.matchMedia(hiDpi).matches) {
  this.bga.images.dontPreloadImages(['pieces.png', 'board.jpg']);
} else {
  this.bga.images.dontPreloadImages(['pieces@2x.png', 'board@2x.jpg']);
}
```

Legacy names: `this.dontPreloadImage(image)`; `this.ensureSpecificGameImageLoading(list)` became `this.bga.images.preloadImage(image)` / `preloadImages([...])`.

### 3.3 Recolour a white piece with CSS

- **Problem:** you only have a white/grey piece image and need it in each player colour.
- **Approach:** multiply-blend a background colour with the image and mask with the same image so the colour does not leak outside the shape. Works with sprites too: add `background-position` and make `mask-size` equal to `background-size`.
- **Status:** `CURRENT`.

```css
.pawn {
  background-color: #ff0000;                 /* the player colour */
  background-blend-mode: multiply;
  background-image: url('img/pawn.png');
  mask: url('img/pawn.png');
  -webkit-mask: url('img/pawn.png');
}
```

### 3.4 Percentage-based sprite positions (scalable sprites)

- **Problem:** sprite offsets in pixels break when the piece is resized.
- **Approach:** use percentages. For a sprite with `N` columns, column `i` (0-based) is at `calc(100% / (N - 1) * i)`; same for rows. Set `background-size` to `N * 100%` (or `cover` for a single row) and drive the size with `width` + `aspect-ratio`.
- **Status:** `CURRENT`. Used by all element recipes in section 8.

```css
.resource { background-image: url(img/cubes.png); background-repeat: no-repeat;
            background-size: cover; aspect-ratio: 1/1; width: 32px; }
.wood     { background-position: calc(100% / (11 - 1) * 9) 0%; }  /* 10th cube of 11 */
```

### 3.5 Format choice and tools

- Square/opaque art (dice, cards): prefer `.jpg` (smaller). Shaped pieces: `.png`.
- Building a sprite sheet from SVGs in Inkscape: *import* (Ctrl+I) each image; copy/paste does not always preserve them.
- Command-line stitching/resizing with ImageMagick `montage`, lossless shrinking, etc.: see `tooling-and-migration.md`.
- File names in `img/` must not contain special characters (they can break page load; see troubleshooting).

---

## 4. Shadows and highlighting

### 4.1 Rectangles and circles: `box-shadow`

- **Approach:** `box-shadow` follows `border-radius`, so it suits rectangles, rounded cards and circles. For an *animated* shadow, put the shadow on a separate element (e.g. `::after`) and animate only its `opacity` to avoid repaints.
- **Status:** `CURRENT`.

```css
.tile { box-shadow: 3px 3px 3px #000000a0; }
```

### 4.2 Irregular shapes: `filter: drop-shadow`

- **Approach:** best performance is to bake the shadow into the PNG (leave room for it in the sprite grid). If that is impossible (e.g. piece rotates but the shadow must not), use `filter: drop-shadow(...)`, which follows the alpha channel and works with CSS sprites.
- **Gotchas:** GPU-heavy, noticeable from about 40 shadowed elements; Safari leaves shadow trails and is slow; Chrome can flicker near other animations. `isolation: isolate; will-change: filter;` fixes some artefacts at a redraw cost. The official stylesheet guidelines carry a warning about drop-shadow, and the wiki says that on Safari it is usually better to disable it entirely.
- **Status:** `CURRENT`, use sparingly.

```css
.token { filter: drop-shadow(0 0 1px #000); }
```

### 4.3 Let the player switch shadows off

- **Problem:** slow devices.
- **Approach:** a user preference whose "disabled" value applies a CSS class (`cssPref`) to the page; CSS under that class removes filters.
- **Status:** `CURRENT` idea, `LEGACY` syntax. The wiki declares it in `gameoptions.inc.php` with `needReload => true`; preferences now live in `gamepreferences.json`, and `cssPref` changes apply instantly so a reload flag is no longer needed for this purpose.

```css
.no-shadow * { filter: none !important; }
```

Preference shape as shown in the wiki (legacy PHP array, id `100`): `name` "Shadows", values `1` = Enabled with `cssPref` `''`, `2` = Disabled with `cssPref` `'no-shadow'`. Translate that to the JSON format documented for `gamepreferences.json`.

### 4.4 Shadow together with `clip-path`

- **Problem:** `drop-shadow` and `clip-path` on the same element do not combine (the shadow is clipped away).
- **Approach:** wrap: shadow on the outer element, clip on the inner one.
- **Status:** `CURRENT`.

```html
<div class="token-wrap"><div class="token"></div></div>
```
```css
.token-wrap        { filter: drop-shadow(0 0 1px #000); }
.token-wrap .token { clip-path: url(#token-path); }
```

### 4.5 Selection highlights

```css
.card.active_slot, .die.active_slot { box-shadow: 0 0 4px 4px blue; }         /* square things */
.active_slot { filter: drop-shadow(0 0 10px blue); cursor: pointer; }         /* shaped things, slow */
.active_slot_simple::after {                                                    /* cheap ring */
  content: " "; position: absolute; width: 110%; top: -5%; left: -5%;
  aspect-ratio: 1/1; border-radius: 50%; box-shadow: 0 0 4px 3px #64b4ff;
}
```

---

## 5. Tooltips

### 5.1 Static tooltips

Use the framework tooltip helpers on an element id. The Cookbook examples call `this.addTooltip(id, helpText, actionText)` and `this.addTooltipHtml(id, html)` (one snippet passes a third numeric argument, apparently a delay in ms). **Status:** `CURRENT` per the Cookbook; confirm the exact modern signature in the front-end docs.

```js
this.addTooltip(token.key, _(info.name) + ' ' + _(info.tooltip), '');
this.addTooltipHtml(card.key, this.buildCardTooltipHtml(card));
```

### 5.2 Dynamic tooltip content (`dijit.Tooltip`)

- **Problem:** tooltip text must be computed at hover time.
- **Approach:** instantiate a raw `dijit.Tooltip` with a `getContent(matchedNode)` callback; whatever string it returns becomes the tooltip's innerHTML. More constructor options exist for matching sub-nodes by selector.
- **Status:** `HACK`/`LEGACY` - not part of the BGA API ("use at your own risk"), depends on dojo/dijit. Only use when static tooltips cannot do the job (an alternative is simply re-adding the static tooltip whenever the underlying data changes).

```js
new dijit.Tooltip({
  connectId: ['my_item_id'],
  getContent: (node) => this.describeItemNow(node.id),
});
```

### 5.3 Tooltips on things inside the log

See 6.5.

---

## 6. Logs and log injection

**Golden rule:** never send HTML from PHP in a notification. It leaks UI into the server, breaks old replays/tutorials when the UI changes (notifications are stored), makes the pre-replay log preview unreadable, wastes bandwidth and DB, and ruins translation. Instead send ids/keys as args and convert them to HTML on the client.

**Translation rule:** only modify the `args` object. Never substitute the `${key}` placeholders inside the `log` string yourself, or the translation lookup fails.

### 6.1 `bgaFormatText(log, args)` - the standard way

- **Problem:** show icons/styled names in log lines and titles.
- **Approach:** define `bgaFormatText` in your game class. The framework calls it for each message; replace selected arg values with HTML and return `{ log, args }`. Guard against double processing and never throw.
- **Status:** `CURRENT`. It replaces overriding `format_string_recursive` (6.4).

```js
// modules/js/Game.js
bgaFormatText(log, args) {
  try {
    if (log && args && !args.processed) {
      args.processed = true;
      for (const key of ['token_name', 'place_name']) {
        if (args[key] !== undefined) args[key] = this.tokenToLogHtml(args[key]);
      }
    }
  } catch (e) {
    console.error(log, args, 'bgaFormatText failed', e.stack);
  }
  return { log, args };
}

tokenToLogHtml(tokenId) {
  const [type, color] = tokenId.split('_');
  if (type === 'wcube') return `<div class="logitem wcube ${color}"></div>`;
  return `'${_(this.gamedatas.token_types[tokenId].name)}'`;   // fall back to translated name
}
```

```php
// PHP: send the id, not a name and not HTML
$this->bga->notify->all('tokenMoved', clienttranslate('Game moves ${token_name}'), [
    'token_name' => $tokenId,
]);
```

Notes:
- `args` contains only what PHP passed to the notify call.
- Arg consistency: historically the mutated args were what your `notif_` handler received, so people sent a value twice under two names. The migration guide says handlers now receive **unmutated** args, so do not duplicate values.

### 6.2 Keep extra args across reload: `preserve`

- **Problem:** `bgaFormatText` needs an arg that is not a `${placeholder}` in the message. It works live but disappears after F5 / in turn-based reload, because history is replayed through a "historical log" notification that strips every arg not referenced in the message.
- **Approach:** list those keys in a special `preserve` array arg.
- **Status:** `CURRENT`.

```php
$this->bga->notify->all('tokenPlaced', clienttranslate('Player placed ${token_name}'), [
    'token_name'  => $tokenId,
    'zone_played' => $zone,
    'preserve'    => ['zone_played'],
]);
```

### 6.3 Alternatives built on `dojo.string.substitute`

Two older techniques hook the dojo substitution that the framework uses underneath. Both need the `dojo/aspect` module, which the wiki says must be the **third** entry of the legacy `define([...])` dependency list.

**a) `${key:functionName}` format function.** Needed when keys are dotted (`${card.name}`, supported for private state args) because a `key in args` test fails for those. Patch `substitute` so its 4th argument (the object holding format functions) is the game object, then name the formatter in the placeholder.

```js
// legacy ggg.js constructor
const game = this;
aspect.before(dojo.string, 'substitute', (template, map, transform) => [template, map, transform, game]);
// formatter signature: (value, key) => html
```
```php
clienttranslate('${player_name} takes ${res:getTokenDiv}')   // 'res' arg is passed to getTokenDiv
```
Warning from the wiki: adopting this late means touching every notification string.

**b) Global `transform` function.** Supply a default transform to every `substitute` call that does not already have one. It receives *every* key of *every* string, including framework keys such as `${id}`, so it must return the value unchanged by default, and your keys should carry a game-specific prefix (the wiki suggests a trigram). No PHP change needed.

```js
const transform = this.getTokenDiv.bind(this);       // (value, key) => html-or-value
aspect.before(dojo.string, 'substitute', (template, map, tr) => {
  if (tr === undefined) return [template, map, transform];
});
```

- **Status:** both `LEGACY` + `HACK` (dojo internals; new projects do not use dojo). Prefer 6.1.

### 6.4 Overriding `format_string_recursive`

- **Approach (old):** override the framework's `format_string_recursive(log, args)`, pre-process args, call the inherited version, post-process the resulting text.
- **Status:** `SUPERSEDED` by `bgaFormatText` (the migration guide says to replace the override; only "the last line" differs).

### 6.5 Regex markers in log text + tooltips on log entries

- **Problem:** card names in the log should be styled and carry a tooltip.
- **Approach:** PHP sends a marker inside the arg text, for example `[Card Name(12)]`. After formatting, a `logInject(text)` step regex-matches markers and swaps each for a `<span>` with a unique id (running counter) and a marker class. After each batch of notifications, find spans not yet processed and attach tooltips.
- **Hooking the "after" step:** with promise notifications pass `onEnd`: `this.bgaSetupPromiseNotifications({ onEnd: this.addTooltipsToLog.bind(this) })` (modern name `this.bga.notifications.setupPromiseNotifications`). Legacy: `dojo.connect(this.notifqueue, 'addToLog', () => this.addTooltipsToLog())`.
- **Status:** the tooltip pass is `CURRENT`; the marker/regex half is `LEGACY`-style - prefer generating the span from an id in `bgaFormatText` (6.1), which avoids fragile regexes and keeps names translatable.

```js
bgaFormatText(log, args) {
  if (args && args.card_id !== undefined && !args.processed) {
    args.processed = true;
    const n = ++this.logSpanCounter;
    const name = _(this.gamedatas.cards[args.card_id].name);
    args.card_name = `<span id="logcard_${n}" class="log-card needs-tt" data-card="${args.card_id}">${name}</span>`;
  }
  return { log, args };
}

addTooltipsToLog() {
  document.querySelectorAll('.needs-tt').forEach((el) => {
    el.classList.remove('needs-tt');                       // never process twice
    this.addTooltipHtml(el.id, this.buildCardTooltipHtml(el.dataset.card));
  });
}
```
(Here PHP must send both `card_name` as placeholder and `card_id` with `'preserve' => ['card_id']`.)

### 6.6 Run code when the log history has finished loading

- **Problem:** historical logs load asynchronously; there is no documented "done" event.
- **Approach:** override the undocumented `setLoader(image_progress, logs_progress)`, call the inherited implementation, and fire your hook once when `logs_progress >= 100`.
- **Status:** `HACK` + `LEGACY` (uses `this.inherited(arguments)` from the dojo class system; undocumented and may break on framework updates). Rarely needed.

```js
setLoader(imageProgress, logsProgress) {
  this.inherited(arguments);                     // mandatory super call (legacy dojo class)
  if (!this.logsLoaded && logsProgress >= 100) { this.logsLoaded = true; this.onLoadingLogsComplete(); }
}
```

### 6.7 Showing a resource icon in a log line

Reuse the same classes as the board element so one CSS rule serves both, e.g. emit `<div class="resource wood" data-value="1"></div>` from `bgaFormatText`.

---

## 7. Database design patterns

Principle: the framework already stores the state machine position, active player, player colours/order and basic scores. Your tables only need "where is every piece and in what state". Static facts (names, costs, effects) belong in material (PHP constants/arrays), not the DB. Real x/y coordinates are almost never needed: store a *zone* plus at most one integer (state or order).

### 7.1 Generic token table (key, location, state)

- **Fits:** euro-style games with workers, dice, tokens, cubes; anything not grid-based.
- **Status:** `CURRENT` pattern (community; implementation in `bga-sharedcode` `modules/tokens.php` and its `dbmodel.sql`).

```sql
CREATE TABLE IF NOT EXISTS `token` (
  `token_key`      varchar(32) NOT NULL,
  `token_location` varchar(32) NOT NULL,
  `token_state`    int(10),
  PRIMARY KEY (`token_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

| token_key | token_location | token_state | meaning |
|---|---|---|---|
| `meeple_red_1` | `home_red` | 0 | worker at home |
| `dice_green_1` | `board_action_mayor` | 3 | die showing 3 on a spot |
| `bread_ff0000` | `tableau_ff0000` | 5 | *counter* token: red has 5 bread |

Countable resources: one row per (resource, owner) with the count in `token_state`; the owner goes into the key to keep it unique. Readable keys make hand-editing the DB for tests easy.

### 7.2 Separate resource-count table

```sql
CREATE TABLE IF NOT EXISTS `resource` (
  `player_id`      int(10) unsigned NOT NULL,
  `resource_key`   varchar(32) NOT NULL,
  `resource_count` int(10) signed NOT NULL,
  PRIMARY KEY (`player_id`, `resource_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```
The wiki also adds a foreign key to `player(player_id)`. `SUPERSEDED` in many cases by the framework's `PlayerCounter` / `TableCounter` classes and by `$this->bga->globals` (any-type globals). The wiki advises **against** adding resource columns to the `player` table.

### 7.3 Normalised token table (auto id, type, arg, location, state)

Same shape as the Deck `card` table: `token_id` auto-increment, `token_type` varchar(16), `token_arg` int, `token_location` varchar(32), `token_state` int. Easier SQL, ids can be shuffled (harder to cheat by crafted requests), but unreadable when debugging and hard to hand-craft test states.

### 7.4 Card tables

- **Minimal:** `card_key` varchar(32) PK, `card_location` varchar(32), `card_state` int. (The wiki's sample DDL is internally inconsistent - `unsigned` varchar, PK on a non-existent `card_id` - do not copy it verbatim.)
- **Deck-compatible (use this unless you write your own access layer):**

```sql
CREATE TABLE IF NOT EXISTS `card` (
  `card_id`           int(10) unsigned NOT NULL AUTO_INCREMENT,
  `card_type`         varchar(16) NOT NULL,
  `card_type_arg`     int(11) NOT NULL,
  `card_location`     varchar(16) NOT NULL,
  `card_location_arg` int(11) NOT NULL,
  PRIMARY KEY (`card_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 AUTO_INCREMENT=1;
```

Gotcha: with Deck, `hand` is one location shared by all players, the owner being `card_location_arg`. If a hand needs an order, visibility flag or other per-card state, you cannot use plain `hand`; use per-player locations such as `hand_<player_id>` or `hand_<color>`.

Deck objects are now created with `$this->deckFactory->createDeck(...)` (class `\Bga\GameFramework\Components\Deck`); `getNew(...)` is deprecated.

---

## 8. Game element recipes

All recipes use the token model of 7.1, a material entry describing the static part, a `<div>` with `data-*` attributes for dynamic state, and CSS selectors on those attributes. Working pens: resource/meeple <https://codepen.io/VictoriaLa/pen/emYgLzR>, playing cards <https://codepen.io/VictoriaLa/pen/mdMzRxa>, 3D die <https://codepen.io/VictoriaLa/pen/QWBBbwz>, tetris tiles <https://codepen.io/VictoriaLa/pen/OJmoZGw>.

Shared client update pattern (notification handler receives the same token object as `getAllDatas`):

```js
placeToken(token) {                       // token = { key, location, state }
  let el = document.getElementById(token.key);
  if (!el) { this.createToken(token); return; }
  el.dataset.state = token.state;
  this.moveToken(token.key, token.location);    // your own animation helper
}
```

Bug to avoid (present in the wiki snippets): `addEventListener('onclick', ...)` never fires; the event name is `'click'`.

### 8.1 Resource (uncounted pool, per-player count)

- **DB:** `wood_ff0000` -> state 3; optional `wood_supply` -> state 40 if the supply is limited.
- **Material:** `'wood' => ['name' => clienttranslate('Wood'), 'tooltip' => clienttranslate('...'), 'type' => 'resource', 'max' => 40]`.
- **DOM:** `<div id="wood_ff0000" class="resource wood" data-value="3"></div>` inside the player panel. Update = set `dataset.value`.
- **CSS:** sprite as in 3.4, value overlay from the attribute:

```css
.resource[data-value]::after {
  content: attr(data-value); position: absolute; width: 100%; height: 100%;
  text-align: center; font-size: xx-large;
  text-shadow: 2px 0 2px #fff, 0 -2px 2px #fff, 0 2px 2px #fff, -2px 0 2px #fff;
}
.player_board_content > .resource { width: 40px; position: relative; }
```
- **UX:** offer resource choices as status-bar buttons carrying the icon rather than asking players to click the player panel. Animate gains with a slide from the board spot to the panel, or a "vapor" effect. A physical resource track on the board can be shown *in addition* to the panel counter.
- If a resource can sit on board locations, model it as a meeple instead.

### 8.2 Meeple (placed piece with a small number of states)

- **DB:** `meeple_ff0000_1` at `actionspot_1`, state 1 (lying) / 0 (standing).
- **Material:** `'meeple_ff0000' => ['name' => clienttranslate('Red Worker'), 'type' => 'meeple meeple_ff0000', 'create' => 8, 'location' => 'supply_ff0000']` - `create`/`location` drive DB seeding in setup.
- **DOM:** `<div id="meeple_ff0000_1" class="meeple meeple_ff0000" data-state="1"></div>` appended to the element whose id equals `token.location`.
- **CSS:** `.meeple[data-state="1"] { background-image: url(...lying...); }` (rotating the div looks poor). Drop-shadow looks good on the board but is discouraged on mobile.
- **UX:** when gaining a meeple from supply, a status-bar button with the icon can replace showing the supply.

### 8.3 Die

- **Rule:** never roll in JS. All randomness comes from PHP `bga_rand()`.
- **DB:** `die_black` at `actionspot_1`, state = face 1..6.
- **CSS (N x 6 `.jpg` sprite):**

```css
.die { background-image: url(img/dice.jpg); background-size: 600%; background-repeat: no-repeat;
       aspect-ratio: 1/1; width: 64px; border-radius: 5%; }
.die[data-state="3"] { background-position: calc(100% / 5 * 2) 0%; }
```
- 3D and N-sided dice: see the dice pens in the code-sharing list.

### 8.4 Card (and square tiles)

- **DB:** `card_project_123` at `tableau_ff0000`, state 1 = used; `card_corp_p1` at `deck_corp`, state 6 = position from top. Add a disambiguator when duplicates exist; leave room in the key for an expansion id. Or use Deck.
- **Material:** everything immutable (name, cost, tags, VP rule, rules text via `clienttranslate`).
- **DOM options:** (1) full English card image only; (2) image without text plus translated text nodes. Values that can change (e.g. discounted cost) go in `data-*` attributes even if printed. Suit/rank can also be data attributes: `<div id="card_H_10" class="card" data-suit="H" data-rank="10">`.

```js
createCard(token) {
  const info = this.gamedatas.token_types[token.key];
  document.getElementById(token.location).insertAdjacentHTML('beforeend', `
    <div id="${token.key}" class="${info.type} ${token.key}" data-state="${token.state}">
      <div class="card_name">${_(info.name)}</div>
      <div class="card_text">${_(info.text)}</div>
    </div>`);
  this.addTooltipHtml(token.key, this.buildCardTooltipHtml(token));
  document.getElementById(token.key).addEventListener('click', (e) => this.onCardClick(e));
}
```

```css
.card { background-image: url(img/cards.jpg); background-size: 1500% auto;   /* 15 columns */
        width: 10em; height: 13.5em; border-radius: 5%; box-shadow: .1em .1em .2em .1em #555; }
.card[data-rank="10"] { background-position-x: calc(100% / (15 - 1) * (10 - 2)); } /* first column is rank 2 */
.card[data-suit="H"]  { background-position-y: calc(100% / (4 - 1) * 1); }         /* 4 rows */
```
- Copy shared art into your own `img/`; do not hot-link BGA URLs.
- Flip animation needs a two-faced "3D" card element. `SUPERSEDED`: the official BgaCards library handles faces, layouts, selection and animation (demo <https://thoun.github.io/bga-cards/demo/index.html>); the legacy `Stock` component also covers html/css/layout/selection. Hand-rolled layouts are described on the wiki "Anti-Stock" page.

### 8.5 Hex tile

Data model identical to cards. Shape via clip-path; highlight via background tint (cheap) or drop-shadow (expensive, and remember 4.4).

```css
.hex { width: var(--hex-width); aspect-ratio: 1 / 1.1193;
       clip-path: polygon(50% 0, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%); }
.hex.active_slot_simple { background-color: rgba(86, 207, 110, .4); }
```

### 8.6 Tetris-like tile

`clip-path` for the shape plus an SVG path for the outline (see pen).

### 8.7 Track

Either a number (resource model) or a marker token whose location names the slot: `tracker_t` at `scale_t_10`. Material can describe the track (`index_start`, `max`, `value_start`, `value_step`, `slot_type`) and individual slots (trigger/effect, tooltip). Generate slots in JS, then move the marker with the normal move animation.

```js
for (let i = t.index_start, v = t.value_start; i < t.index_start + t.max; i++, v += t.value_step) {
  trackEl.insertAdjacentHTML('beforeend', `<div id="${t.key}_${i}" class="${t.slot_type}" data-value="${v}"></div>`);
}
```
(The wiki's version has the closing quote of `class` misplaced so `data-value` ends up inside the class attribute.)

---

## 9. Player panels

- **Get the panel element:** `this.bga.playerPanels.getElement(playerId)` (legacy: `this.getPlayerPanelElement(playerId)`, or querying `#player_board_<id> > .player-board-game-specific-content` as the Cookbook does).
- **Score counter:** `this.bga.playerPanels.getScoreCounter(playerId)` (legacy `this.scoreCtrl[playerId]`).
- **Colour to player:** `this.getPlayerIdByColor(color)` (used by the Cookbook when token keys contain colours).
- **Automata:** `this.bga.players.addAutomataPlayerPanel(...)` replaces hand-built bot panels.
- **Status:** `CURRENT`.

```js
for (const playerId in gamedatas.players) {
  this.bga.playerPanels.getElement(playerId).insertAdjacentHTML('beforeend',
    `<div id="wood_${gamedatas.players[playerId].color}" class="resource wood" data-value="0"></div>`);
}
```

---

## 10. State / args patterns and CSS state classes

### 10.1 Style by current state

- **Problem:** show/hide or restyle elements depending on the game state without JS.
- **Approach:** `#overall-content` carries the class `gamestate_<stateName>`.
- **Status:** `CURRENT`.

```css
#discard_pile { display: none; }
.gamestate_playerTurn #discard_pile { display: block; }
```

### 10.2 Compute on the server, send through state args

- **Problem:** working out legal moves in JS is painful and duplicates rules.
- **Approach:** compute possible moves in the state's args method in PHP and let the client just highlight them (as the Reversi tutorial does).
- **Rules:** an args method must return an **array**; it must not use the *current* player (there is none - no request from a user); it does not run again when you read the state with `getCurrentMainState()`.
- **Status:** `CURRENT`.

### 10.3 Everything a notification changes must also be in `getAllDatas`

A player may load or refresh at any moment; the page is rebuilt only from `getAllDatas`. PHP globals do not survive between requests - persist in the DB. Action responses carry no payload: results reach clients only through notifications.

---

## 11. Multi-step interactions and client states

### 11.1 Selection class (no extra state)

- **Problem:** "pick a worker, then pick a spot" as one server action.
- **Approach:** first click toggles a `selected` class (with visible CSS); second click reads the selected element and sends both ids. If nothing valid is selected, show an error with the message helper. Clear selection whenever the state changes. Optionally change the title prompt.
- **Status:** `CURRENT`.

```js
onSpotClick(spotId) {
  const worker = document.querySelector('.worker.selected');
  if (!worker) { this.bga.dialogs.showMessage(_('Select a worker first'), 'error'); return; }
  this.bga.actions.performAction('actPlaceWorker', { worker: worker.id, spot: spotId });
}
```

### 11.2 Client states

- **Problem:** multi-step input, steps that may dead-end and need cancelling, or the same sub-flow reachable from several server states.
- **Approach:** define client-only states (name them `client_...`). On the first click store partial input in a member (e.g. `this.clientStateArgs`), then switch to the client state with a new prompt. In that state enable the legal targets and add a Cancel button that restores the server state. The final click sends one server action built from the stored args. Put cleanup in one `cancelLocalStateEffects()` helper and call it both from Cancel and when the server rejects the action.
- **API:** `this.bga.states.setClientState(name, args)`, `this.bga.states.restoreServerGameState()`, `this.bga.states.isOnClientState()` (legacy: `this.setClientState`, `this.restoreServerGameState`, `this.on_client_state`).
- **Status:** `CURRENT`. With more than two steps you must also undo any local animations on cancel.

```js
onWorkerClick(workerId) {
  this.clientStateArgs = { worker: workerId };
  this.bga.states.setClientState('client_pickLocation', {
    descriptionmyturn: _('${you} must select a location'),
  });
}

// when entering / updating buttons for any state:
if (this.bga.players.isCurrentPlayerActive() && this.bga.states.isOnClientState()) {
  this.bga.statusBar.addActionButton(_('Cancel'), () => this.cancelLocalStateEffects(), { color: 'secondary' });
}

cancelLocalStateEffects() {
  this.clientStateArgs = {};
  document.querySelectorAll('.selected').forEach((e) => e.classList.remove('selected'));
  this.bga.states.restoreServerGameState();
}
```

Reference implementation: `sharedcode.js` in `bga-sharedcode` (states `playerTurnPlayCubes` / `client_selectCubeLocation`).

---

## 12. Action stacks

For games with chained/triggered effects (stack, queue or free-order list).

### 12.1 Client-side stack

- **Precondition:** every step must be undoable locally: no dice, no card draws, no other-player interaction.
- **Flow:** keep `this.unprocessed_actions`; when the player plays something, read its effects from the client copy of the material and push them; a dispatcher pops the next effect and enters the matching client state; each player decision moves the effect into an accumulated argument list; when the stack is empty send **one** server action with everything.
- **Benefit:** undo is free - restoring the server state discards all local steps (local animations must be reverted by you).
- **Status:** `CURRENT` pattern, no code in the wiki. Examples named: Ultimate Railroads (random-access list), Lewis and Clark (queue, effects may be partly declined), Bonsai (open source).

### 12.2 Server-side stack

- **Table:** effect index (ordering), effect type, arguments, owner player id.
- **Flow:** player action pushes effects (plus triggered ones) -> transition to a "dispatcher" game state -> dispatcher takes the top effect, sets the active player, jumps to the player state that resolves it (if several effects are eligible the player first chooses one) -> that state's args come from the effect row -> the action removes the effect, may push more, returns to the dispatcher -> on empty stack the dispatcher moves on to next-player logic.
- **Status:** `CURRENT` pattern. Examples named: Tapestry, Terraforming Mars.

```php
// dispatcher game state (sketch; effect helpers are your own)
function stDispatch() {
    $effect = $this->effects->top();
    if ($effect === null) { $this->gamestate->nextState('nextPlayer'); return; }
    $this->gamestate->changeActivePlayer((int) $effect['owner']);
    $this->gamestate->nextState($effect['type']);     // transition name per effect type
}
```

---

## 13. Out-of-turn actions

### 13.1 "Un-pass" in a multi-active state

- **Problem:** a player who passed in a simultaneous state wants back in. Same trick serves any "at any time you may..." action (re-ordering a hand, trading, ...).
- **Approach:** server action that re-activates the caller; client shows a button to *inactive non-spectator* players and calls the action with the client-side check disabled.
- **Status:** `CURRENT`.

```php
function actCancel() {
    $this->gamestate->setPlayersMultiactive([(int) $this->getCurrentPlayerId()], 'error', false);
}
```
```js
onUpdateActionButtons(stateName, args) {
  if (this.bga.players.isCurrentPlayerActive()) {
    // normal buttons
  } else if (!this.bga.players.isCurrentPlayerSpectator() && stateName === 'multiPlayerChoice') {
    this.bga.statusBar.addActionButton(_('Oh no!'),
      () => this.bga.actions.performAction('actCancel', null, { checkAction: false }),
      { color: 'secondary' });
  }
}
```

Always pass an **array** to `setPlayersMultiactive` (a bare id produces `count()`/`implode()` warnings). Whether the PHP side additionally needs `#[CheckAction(false)]` is not stated in this recipe - see section 20.

---

## 14. Undo

Not in the Cookbook; from the official `logs` API page.

- **Built-in:** the framework has a DB savepoint undo ("Undo moves" in the main game logic docs) governed by the BGA Undo policy <https://en.doc.boardgamearena.com/BGA_Undo_policy>.
- **Custom undo:** `$this->bga->logs` removes the log lines of reverted moves.
  - `getCurrentMoveId(): int` - call during the action you may later undo; store it with the data needed to revert.
  - `remove(int $startMoveId): void` - deletes logs of that move and all later ones, sends `bgaRemoveLogs` to clients, and stops DB recording of any further notification in the same request.
- **Order matters:** restore DB data -> notify clients so the UI matches -> clear your saved undo data -> call `remove` **last**. After it, send no more game notifications and perform no gameplay; a state transition is allowed only to return to the restored decision point. `remove` does not undo DB changes or rebuild the UI by itself.
- **Status:** `CURRENT`.

```php
// in the action
$this->bga->globals->set('undoMove', [
    'tileId' => $tileId, 'from' => $previousLocation,
    'moveId' => $this->bga->logs->getCurrentMoveId(),
]);

// in the undo action
$undo = $this->bga->globals->get('undoMove');
$this->moveTileInDb($undo['tileId'], $undo['from']);                       // your helper
$this->bga->notify->all('tileRestored', '', ['tileId' => $undo['tileId'], 'location' => $undo['from']]);
$this->bga->globals->delete('undoMove');
$this->bga->logs->remove($undo['moveId']);                                 // last
```

Client-only alternatives: client states (11.2) and a client action stack (12.1) give undo for free until the single server call. Community helper for per-action undo: <https://github.com/Ginso/UndoFunctions>.

---

## 15. Errors, versioning and deploy safety

### 15.1 Handle a specific server error in JS (e.g. "confirm first")

- **Problem:** the server discovers mid-action that confirmation is required; it must roll back and the client must ask, without a red error banner.
- **Approach:** throw a user exception carrying a machine-readable marker (do not translate it). The exception rolls back the DB transaction and discards queued notifications. Catch it on the client and re-send with a flag.
- **Legacy form:** `throw new \BgaUserException('!!!endGameConfirm', 9001)` plus an override of `showMessage(msg, type)` that swallows messages starting with `!!!`, and `.catch((error, errorMsg, errorCode) => ...)` on `bgaPerformAction`.
- **Modern form (as used by the Cookbook's version-check recipe):** `UserException` with a `NotificationMessage` whose args carry a flag; the `this.bga.actions.performAction` rejection value is `{ message, args }`.
- **Status:** `CURRENT` (modern form). See section 20 about suppressing the banner in the modern form.

```php
use Bga\GameFramework\UserException;
use Bga\GameFramework\NotificationMessage;

public function actFoo(bool $didConfirm = false): void {
    // ... apply the move ...
    if ($this->moveEndsGame() && !$didConfirm) {
        throw new UserException(new NotificationMessage('', ['endGameConfirm' => true]));
    }
}
```
```js
async foo(didConfirm = false) {
  try {
    await this.bga.actions.performAction('actFoo', { didConfirm });
  } catch (error) {
    if (error?.args?.endGameConfirm) {
      await this.bga.dialogs.confirmation(_('Doing this now will end the game'));   // Promise-based
      return this.foo(true);
    }
    throw error;
  }
}
```

### 15.2 Force clients to reload after a deploy

- **Problem:** after deploying, PHP is new immediately but open tabs keep old JS/CSS until refreshed; mismatches cause phantom bugs.
- **Approach:** put the server game version in `getAllDatas`; send it back with every action; the server compares with `!=` (so rollbacks are handled too) *before anything else, including the action-allowed check* (possible actions may differ between versions); on mismatch throw a flagged user exception; the client shows a dialog and reloads. Simplest variant: throw a visible exception telling the user to reload.
- **Status:** `CURRENT`.

```php
protected function getAllDatas(): array {
    return [ /* ... */ 'version' => $this->bga->tableOptions->getGameVersion() ];
}

public function checkVersion(int $clientVersion): void {
    if ($clientVersion != $this->bga->tableOptions->getGameVersion()) {
        throw new UserException(new NotificationMessage('', ['checkVersion' => true]));
    }
}

#[CheckAction(false)]
public function actPlay(int $version, int $cardId): void {
    $this->checkVersion($version);
    $this->checkAction('actPlay');      // or $this->gamestate->checkPossibleAction('actPlay')
    // ...
}
```
```js
act(action, args = {}, options) {
  args.version = this.gamedatas.version;
  return this.bga.actions.performAction(action, args, options).catch((error) => {
    if (error?.args?.checkVersion) {
      return this.bga.dialogs.multipleChoice(_('A new version of this game is now available'),
        [_('Reload Required')]).then(() => window.location.reload());
    }
    throw error;
  });
}
```
(The wiki snippet calls an undefined `reject(error)` in the else branch and has an extra `)` in the PHP `if`; re-throw instead.)

### 15.3 Block table creation during a risky deploy

- **Problem:** a bad production deploy is hard to repair for turn-based tables created while it was live.
- **Approach:** announce maintenance in the game group; add an impossible start condition (`minplayers` of 32) on **every** value of an existing option (create a dummy option if the game has none), with a maintenance message. Click "Reload game options configuration", verify on Studio that no table can be created, deploy, wait (about 15 minutes if real-time tables are running; about a day if only turn-based), then remove the condition and deploy again.
- **Status:** `CURRENT` (JSON form); the PHP array form in `gameoptions.inc.php` is `LEGACY`.

```json
"startcondition": {
  "0": [ { "type": "minplayers", "value": 32, "message": "Maintenance in progress. Table creation is disabled." } ],
  "1": [ { "type": "minplayers", "value": 32, "message": "Maintenance in progress. Table creation is disabled." } ]
}
```

---

## 16. PHP patterns

### 16.1 Deterministic player order (teams, seating options)

- **Problem:** turn order must follow an option (e.g. partners opposite) instead of the random default.
- **Approach:** in `setupNewGame`, the `$players` array has the init-only attribute `player_table_order` (order of arrival at the table). Sort by it to get seat indexes, map through the permutation chosen by the option, and write the result into `player_no` in the `INSERT INTO player`. Then call `reattributeColorsBasedOnPreferences` and `reloadPlayersBasicInfos` as the template does.
- **Fairness rule:** random order must remain the default; non-random choices should be limited to friendly mode (collusion risk).
- **Status:** `CURRENT` technique. The wiki reads the option with `getGameStateValue('playerTeams')` (`LEGACY`); use `$this->tableOptions->get($optionId)`.

```php
$seat = [];
foreach ($players as $pid => $p) { $seat[$p['player_table_order']] = $pid; }
ksort($seat);
$seatOf = array_flip(array_values($seat));          // player id => 0..n-1

$perm = match ((int) $this->tableOptions->get(OPTION_TEAMS)) {
    TEAM_1_2    => [0, 2, 1, 3],
    TEAM_1_4    => [0, 1, 3, 2],
    TEAM_RANDOM => $this->shuffled([0, 1, 2, 3]),   // your helper
    default     => [0, 1, 2, 3],                    // partners 1 and 3
};

$rows = [];
foreach ($players as $pid => $p) {
    $color = array_shift($default_colors);
    $rows[] = sprintf("('%s','%s','%s','%s','%s','%s')", $pid, $color, $p['player_canal'],
        addslashes($p['player_name']), addslashes($p['player_avatar']), $perm[$seatOf[$pid]]);
}
$this->DbQuery('INSERT INTO player (player_id, player_color, player_canal, player_name, player_avatar, player_no) VALUES '
    . implode(',', $rows));
$this->reattributeColorsBasedOnPreferences($players, $gameinfos['player_colors']);
$this->reloadPlayersBasicInfos();
```

### 16.2 Keep `setupNewGame` thin

Logging does not work inside `setupNewGame`. Leave the template code alone and call one own function (e.g. `initTables()`) at the end; expose the same function through a `debug_` method so it can be re-run with logs. Details in `debugging-and-troubleshooting.md`.

### 16.3 Scoring

The Cookbook has no scoring recipe. From the migration guide: use the prebuilt counters `$this->playerScore` and `$this->playerScoreAux` instead of SQL updates on `player_score` / `player_score_aux`; they also update the panel, so drop hand-written score notifications. Client side: `this.bga.playerPanels.getScoreCounter(playerId)`. See the PlayerCounter/TableCounter docs for the method list (not covered by the sources of this file).

### 16.4 Randomness

All dice/shuffles on the server with `bga_rand()` (or Deck shuffling). Never in JS.

### 16.5 Type juggling to remember

- DB values (including `getGameStateValue`) come back as **strings**: cast with `(int)`.
- String concatenation in PHP is `.`, not `+`.
- Compare strings with `===` (hex colours like `'000000'` vs `'4baae2'` misbehave with `==`).
- On the client, notification numbers may be strings: `parseInt(x, 10)` before arithmetic.

### 16.6 Automated PHP modernisation with Rector

- **Problem:** fix deprecated syntax in bulk (example: `"${var}"` interpolation -> `"{$var}"`).
- **Approach:** `composer global require --dev rector/rector`; commit first; add a temporary `rector.php` at the project root; dry-run; run; delete the config.
- **Status:** `CURRENT` (tooling).

```php
<?php
use Rector\Config\RectorConfig;
use Rector\Php82\Rector\Encapsed\VariableInStringInterpolationFixerRector;

return RectorConfig::configure()
    ->withPaths([__DIR__])
    // ->withPreparedSets(typeDeclarations: true)     // or a whole prepared set
    ->withRules([VariableInStringInterpolationFixerRector::class]);
```
```sh
~/.config/composer/vendor/bin/rector process --dry-run     # Linux path; Windows global path not documented
~/.config/composer/vendor/bin/rector process
```

### 16.7 Running PHP locally

The Cookbook only links to the wiki page "Testing by developer" (PHP section) for building a test class around the game with framework stubs. Stubs: `bga-sharedcode` (`misc/module/table/table.game.php`).

---

## 17. Client storage

- **Problem:** remember something per browser/device (e.g. a custom zoom level).
- **Approach:** `localStorage`, key prefixed with the game name; sanitise on read so a bad value can never make the game unusable. Game data belongs in the DB and user choices in user preferences; localStorage is only for device-specific UI state.
- **Status:** `CURRENT`.

```js
setup(gamedatas) {
  this.setZoom(localStorage.getItem(`${this.game_name}_zoom`));
}
setZoom(value) {
  let zoom = parseFloat(value) || 1;
  if (zoom < 0.1 || zoom > 10) zoom = 1;
  this.zoom = zoom;
  localStorage.setItem(`${this.game_name}_zoom`, String(zoom));
  // apply the zoom to your board container here
}
```
(The wiki uses `parseInt`, which would truncate fractional zooms; `this.game_name` is the property it uses for the prefix.)

---

## 18. Algorithms

### 18.1 Permutations in lexicographic order (PHP generator)

- **Problem:** iterate over orderings of a small array and stop early, without materialising all `n!` arrays.
- **Approach:** sort, yield, then repeatedly compute the next lexicographic permutation: find the largest `k` with `a[k] < a[k+1]`; find the largest `l > k` with `a[k] < a[l]`; swap; reverse the tail after `k`. Duplicates are handled naturally (`[4,1,2,3,4]` yields 60 permutations, not 120).
- **Status:** `CURRENT`.

```php
function permutations(array $a): \Generator {
    sort($a);
    $n = count($a);
    while (true) {
        yield $a;
        for ($k = $n - 2; $k >= 0 && $a[$k] >= $a[$k + 1]; $k--);
        if ($k < 0) return;
        for ($l = $n - 1; $a[$l] <= $a[$k]; $l--);
        [$a[$k], $a[$l]] = [$a[$l], $a[$k]];
        $tail = array_reverse(array_slice($a, $k + 1));
        array_splice($a, $k + 1, $n, $tail);
    }
}
foreach (permutations([4, 1, 2, 3, 4]) as $p) { if ($this->isGoodEnough($p)) break; }
```

### 18.2 Other algorithms (pointers only)

Hex grids, shortest path on hex (Dijkstra), largest connected area on hex/square grids, tetris piece rotation/fit, line of sight on hex: no code in the wiki, only names of games that implement them (see code sharing list in `tooling-and-migration.md`). Hex maths reference: <https://www.redblobgames.com/grids/hexagons/>.

---

## 19. Code organisation pointers

- TypeScript + SCSS build: wiki page "Using Typescript and Scss"; build scripts `npm run build:ts` / `npm run build:scss` from the default `package.json`.
- Vue: the wiki page "Using Vue" is an empty stub (one sentence, Vue 3). Nothing usable.
- PHP local test class: wiki "Testing by developer".
- State classes in `modules/php/States`, material as PHP classes: see migration section of `tooling-and-migration.md`.

---

## 20. Unclear / verify

- **Tooltip helper names.** The Cookbook uses `this.addTooltip(...)`, `this.addTooltipHtml(...)` and once `this.addTooltipHTML(...)` (capital HTML, with a third numeric argument). Confirm exact names/signatures against the front-end docs or `bga-framework.d.ts`.
- **`$this->tableOptions` vs `$this->bga->tableOptions`.** The migration guide writes `$this->tableOptions->get(...)`, `->isTurnBased()`, `->isRealTime()`; the Cookbook writes `$this->bga->tableOptions->getGameVersion()`. Likewise `$this->userPreferences`, `$this->playerScore`, `$this->legacy`, `$this->deckFactory` are written without `bga->` in the migration guide while notify/globals/logs/debug use `$this->bga->...`. Check `_ide_helper.php` for which accessors exist.
- **`getGameVersion()`** appears only in the Cookbook recipe; verify it exists on the table options object.
- **`#[CheckAction(false)]` for out-of-turn actions.** Shown in the version-check recipe, not in the un-pass recipe. An inactive player's action presumably needs it on the PHP side as well as `{ checkAction: false }` on the JS side; verify in the actions docs.
- **Suppressing the red banner with modern exceptions.** The legacy recipe overrides `showMessage`; the modern recipe throws a `UserException` with an empty message and a flag in args. Whether an empty message shows no banner is implied but not stated.
- **`this.inSetup`, `g_replayFrom`, `this.game_name`, `this.notifqueue`** are used by wiki snippets without documentation; treat as legacy internals.
- **`onUpdateActionButtons` / `this.addActionButton(id, label, handler)`** in the client-state recipe are the legacy entry points; the modern class structure (state classes on the JS side, `this.bga.statusBar.addActionButton(label, callback, options)`) is described in the Game.js docs, outside this file's sources.
- **Wiki DDL for the "minimal" card table** is syntactically wrong; only the Deck-compatible DDL is reliable.

---

## Sources

- https://en.doc.boardgamearena.com/BGA_Studio_Cookbook
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/logs/
- https://en.doc.boardgamearena.com/BGA_Studio_Migration_Guide (modern names for legacy calls)
- https://en.doc.boardgamearena.com/I_wish_I_knew_this_when_I_started
- https://en.doc.boardgamearena.com/Troubleshooting (type-juggling notes)
- https://en.doc.boardgamearena.com/BGA_Code_Sharing (pens and example games referenced)
- https://en.doc.boardgamearena.com/Using_Vue
- Referenced from the Cookbook: https://github.com/elaskavaia/bga-sharedcode , https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-cards/ , https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-stylesheet/#general-rules , https://bga-devs.github.io/blog/posts/translations-summary/ , https://getrector.com/
