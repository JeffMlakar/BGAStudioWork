# 9. Field notes from building Tanimos

Things learned while building an original game (Tanimos: free-form SVG table, no grid, no card
library) on Studio in December 2026. Everything here was observed on Studio, not read.
The game's repository is `C:\GitHubPersonal\Tanimos`.

## Server

| Observation | What to do |
|---|---|
| With a `getAllDatas` that returns its own `players` array, the client's `gamedatas.players[id]` had `name` and `color` but **no `score`** (it was `undefined`; the panel counter was right). | Put every value the client draws into `getAllDatas` yourself, e.g. `'score' => $this->bga->playerScore->get($no)`. Do not rely on merged fields. |
| A `#[StringParam(enum: [...])]` and `#[IntParam(min:, max:)]` reject bad values before the action body runs (forged `slot: 9`, `replacement: 'Z'` never reached the code). | Use them; keep the body for rules that depend on the position. |
| An option that makes an argument meaningless (here: "random replacement") still receives whatever the client sends. | Ignore the argument on the server in that mode; never trust the client to send the neutral value. |
| Geometry in PHP: exact integer coordinates (here 4 integers per point on the basis 1, √2/2·(1,1), (0,1), √2/2·(-1,1)) made overlap and "same point" tests exact and identical in PHP and JS. | For any game without a grid, avoid floats in rules. Generate test vectors from one implementation and replay them in the other (`tests/gen_vectors.mjs` → `tests/geo_test.php` in Tanimos). |

## Client

| Observation | What to do |
|---|---|
| BGA itself listens to **Enter** (it opens the table chat), so a plain `keydown` listener for Enter does nothing useful. | Listen in the capture phase and stop the event: `document.addEventListener('keydown', h, true)` + `e.preventDefault(); e.stopPropagation()` when you handle the key. Ignore keys while the target is an input. |
| The `cssPref` class of a preference value is put on `<html>`. | Style with `.my_pref_class .thing {}`; this also reaches tooltips and status bar buttons, which live outside the game area. |
| Tooltips (`addTooltipHtml`) and status bar buttons are outside the game area element. | Do not scope their CSS under your root element. |
| A wheel-zoomable table that fills the screen traps page scrolling. | Keep the player's own hand above the table so that scrolling is not needed during a turn, and add a preference "wheel zooms / wheel scrolls (Ctrl+wheel zooms)". |
| `getScreenCTM()` on the SVG group gives correct pointer-to-world conversion under BGA's page zoom and under your own pan/zoom/rotate transform. | Use it instead of computing offsets by hand. |
| On a narrow screen BGA scales the whole interface so that it is `game_interface_width.min` wide. CSS media queries still see the **real** viewport width. | A `@media (max-width: …)` block that rearranges the layout fires although the layout already fits: keep such blocks minimal. |
| Studio's replay "Go to end of game" played every notification at normal speed (`bgaAnimationsActive()` stayed true). | Still guard waits with `bgaAnimationsActive()`, and keep notification handlers short. |
| `statusBar.addActionButton(label, cb, {classes, title})` returns the button: appending an SVG to it gives picture buttons. | Set `title` for accessibility. |

## Testing through the browser

| Observation | What to do |
|---|---|
| The game runs in an iframe of `tableview`; `gameui` there is the framework object, not your `Game` instance. | Expose the instance for tests: `window.mygame = this` in the constructor, then `document.querySelector('iframe').contentWindow.mygame`. |
| Two browser tabs on the same table with `&as=<player id>` each act as their seat at the same time. | For a 2-player scripted game: start a polling loop in each tab ("if it is my turn, act"). For more seats use the toolbar's ▶ with a move count: it runs the PHP `zombie` of whoever is active. |
| Table options can be set by script on the table configuration page. | `select[id$="gameoption_<id>_input"]`: set `.value`, dispatch a bubbling `change` event. Both the desktop and the `mob_` copy exist. |
| The number of players is remembered from the previous table. | Read it from the page before Express start. |
| A client-side bot that goes through `performAction` makes full-game tests cheap, and the same module runs in Node for simulations. | Keep bot and rules free of DOM access (`modules/js/geo.js`, `bot.js` in Tanimos). |
| Replay check: `https://studio.boardgamearena.com/gamereview?table=<id>` → **Choose this player** → ⏭ → **Go to end of game**; compare with the live end position. | Part of the checklist. |

## Simulation as a design tool

For an original game, a Node simulator built on the game's own rule module answers design
questions quickly (game length per player count, first-player advantage, which cards are too easy,
what a different supply rule does). See `tools/sim.mjs` and `docs/SUPPLY-MECHANICS.md` in Tanimos.
Bots are weak players: trust comparisons between variants more than absolute numbers.
