# 7. Art pipeline

Rules and background are in [reference/frontend-art-css-mobile.md](reference/frontend-art-css-mobile.md).
This page is the working procedure.

## BGA's rules for images

| Rule | Detail |
|---|---|
| Location | `img/` in the project |
| File names | No spaces, no parentheses. Deployment breaks otherwise |
| Size | At most 4096 x 4096 px per file |
| Format | WebP for raster art, SVG for icons and simple shapes |
| Sprites | Combine pieces of one kind into one sheet. Aim for about a dozen files, each under about 2 MB |
| Preloading | Everything in the root of `img/` is downloaded by every player. Put optional art (expansions, per-colour boards) in sub-folders |
| Text | Keep translatable text out of images; overlay it in HTML |

Display images smaller than their pixel size (roughly 2x) so they stay sharp when zoomed.

## Tools

| Tool | Use it for | Notes |
|---|---|---|
| `tools/make_sprite.py` (Pillow) | Sprite sheets, WebP conversion, placeholders, checking | Scriptable and repeatable. Installed and tested here |
| Paint.NET | Hand editing: cropping scans, touch-ups, transparency | Saves WebP natively. No command line, so not for batch work |
| Inkscape | Vector art: icons, tokens, card frames, boards made of shapes; removing text layers from PDFs | Free. Exports SVG and PNG, and has a command line. Not installed here |
| Krita or GIMP | Painting and heavier raster editing | Free. Either is stronger than Paint.NET for illustration |
| Figma or Affinity Designer | Card layout with many variants | Optional |

For a game you designed, the most maintainable route is usually: draw components as vectors (or
export them from wherever the print files were made), export each piece as PNG at about twice its
on-screen size, then pack with the script. Keep the editable sources in `misc/` (never deployed)
or outside the repo.

## Commands

```
# Pack a folder of same-sized pieces (sorted by file name) into one sheet. Prints the CSS.
python tools/make_sprite.py pack misc/art/cards img/cards.webp --cols 10 --cell 240x336

# Shrink and convert a board or background.
python tools/make_sprite.py convert misc/art/board.png img/board.webp --max 2048

# Labelled placeholders, so the game is playable before art exists.
python tools/make_sprite.py placeholders misc/art/tokens --size 120x120 --labels "Wood,Stone,Gold"

# Verify what is about to be deployed.
python tools/make_sprite.py check img
```

Name source files so that alphabetical order equals the order your code expects
(`00_wood.png`, `01_stone.png`, ...). The frame index is then the piece's type id.

## Showing a sprite frame

The percentage form works at any display size:

```css
.card-front {
  background-image: url('img/cards.webp');
  background-size: 1000% 400%;                    /* columns x 100%, rows x 100% */
}
```

```js
// column and row of this card in a 10 x 4 sheet
div.style.backgroundPosition = `${col * 100 / 9}% ${row * 100 / 3}%`;   // divide by (count - 1)
```

The Hearts tutorial does exactly this for its 13 x 4 card sheet (`setupFrontDiv` in `Game.js`).

## Hidden pieces

A face-down card must not carry its identity anywhere in the page: no data attribute, no CSS class,
no background position. Send the client only an id for hidden cards and draw the back. `bga-cards`
handles this through `isCardVisible`.

## Working order

1. Start with placeholders at the right proportions. Get the game playable.
2. Replace placeholders family by family (cards, tokens, board) without changing element sizes or ids.
3. Run `make_sprite.py check img` and look at "Preloaded assets" in the debug toolbar.
4. Check light and dark themes and a phone-width window.

## Images outside the game

The game box, icon, banner and screenshots shown in BGA's game list are uploaded through the Game
Metadata Manager in Studio, not placed in `img/`. Its required formats are listed in the manager
itself; see [reference/lifecycle-licensing-release.md](reference/lifecycle-licensing-release.md)
section 8. This was read, not done, for the tutorials.

## Rights

Only use art you own or are licensed to use. For a published game, do not commit the publisher's
original high-resolution files to a public repository; commit only the web-resolution exports the
game needs. BGA's own skill for AI agents forbids generating or redrawing game art: work from the
supplied originals.
