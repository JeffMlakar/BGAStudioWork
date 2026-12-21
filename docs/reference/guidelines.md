# BGA Studio guidelines: design, UX and code checklist

A condensed, checkable version of every Board Game Arena (BGA) guideline for game adaptations. BGA admins review a game against these before it moves from alpha to beta and on to release, so treat this file as the acceptance criteria for the interface and the code.

How to read the markers:

- **MUST**: the docs use mandatory wording ("must", "never", "forbidden", "mandatory", "required").
- **SHOULD**: the docs use advisory wording ("should", "recommended", "prefer", "ideally", "avoid").
- *(legacy)*: comes only from the older community wiki; the current official docs do not repeat it, or say it differently.
- Section letters such as A.2 or E.3 are the numbering used in the official UX guidelines, kept so an admin's review comment can be matched to an item.

## Contents

1. [Layout (A.1)](#1-layout-a1)
2. [Action bar (A.2)](#2-action-bar-a2)
3. [Player panels (A.3)](#3-player-panels-a3)
4. [Popups (A.4)](#4-popups-a4)
5. [Zoom (A.5)](#5-zoom-a5)
6. [Tooltips (B.1)](#6-tooltips-b1)
7. [Unavailable actions (B.2)](#7-unavailable-actions-b2)
8. [Confirmation, undo, reset, restart (B.3)](#8-confirmation-undo-reset-restart-b3)
9. [BGA undo policy](#9-bga-undo-policy)
10. [Text, fonts and translatability (C.1)](#10-text-fonts-and-translatability-c1)
11. [Highlights (C.2)](#11-highlights-c2)
12. [Button colours, player colours (C.3)](#12-button-colours-player-colours-c3)
13. [Sizing and responsiveness (C.4, E.3)](#13-sizing-and-responsiveness-c4-e3)
14. [Background and theming (C.5)](#14-background-and-theming-c5)
15. [Error feedback to players (D.1)](#15-error-feedback-to-players-d1)
16. [Game logs (D.2)](#16-game-logs-d2)
17. [Animation and timing (D.3)](#17-animation-and-timing-d3)
18. [Sound (D.4)](#18-sound-d4)
19. [Accessibility and colour blindness (E.1, E.2)](#19-accessibility-and-colour-blindness-e1-e2)
20. [Settings and preferences (E.4)](#20-settings-and-preferences-e4)
21. [Endgame and replays (F.1)](#21-endgame-and-replays-f1)
22. [Refresh and continuity (F.2)](#22-refresh-and-continuity-f2)
23. [Technical error handling (F.3)](#23-technical-error-handling-f3)
24. [Code: general](#24-code-general)
25. [Code: front end](#25-code-front-end)
26. [Code: back end](#26-code-back-end)
27. [Code: database](#27-code-database)
28. [Assets and performance](#28-assets-and-performance)
29. [Game content rules](#29-game-content-rules)
30. [Forbidden things at a glance](#30-forbidden-things-at-a-glance)
31. [The official 10-point pre-release UX checklist](#31-the-official-10-point-pre-release-ux-checklist)
32. [Unclear / verify](#32-unclear--verify)
33. [Sources](#33-sources)

---

## 1. Layout (A.1)

The stated aim: most games are playable immediately on any device, desktop or phone.

- [ ] **SHOULD** Design the main view around a roughly square area that holds most or all of what the active player needs for the current turn.
- [ ] **SHOULD** Put secondary information (other players' progress, secondary boards) further down the page and let the player scroll vertically to reach it.
- [ ] **MUST** Every game component that would be visible on a real table is visible on the page without opening a popup.
- [ ] **SHOULD** Centre the whole game for the user, make it fit large screens, and leave a "no action" margin around it so players can deselect, click freely, or scroll on a phone.
- [ ] **SHOULD** Use HTML anchors to jump between distant areas of a tall layout.
- [ ] **SHOULD** Use spacers and semi-transparent white blocks so players can tell which pieces are theirs and how to use them.
- [ ] **MUST** Score, whose turn it is, and objectives stay accessible at all times. Accessible means easy to open (button, tab, or panel inside the main game view); it does not mean permanently on screen.
- [ ] **MUST** That always-accessible information is not placed on the player panels as its home.
- [ ] **SHOULD** Put rarely used abilities in tooltips.
- [ ] **MUST** No in-game branding: no logos or brand elements that are not part of the game itself. Wording tied to game mechanics is fine.
- [ ] **SHOULD** Follow the layout rule of thumb: centre = shared actions; top and bottom = global information; panels = private resources. Stack for mobile; avoid endless scrolling.
- [ ] **SHOULD** Keep related information together (for example, do not spread resources across three corners).
- [ ] **SHOULD** *(wiki checklist)* If game elements do not fill the available width, centre them.

## 2. Action bar (A.2)

The action bar (status bar) always shows the current state: the turn in progress, the player being waited for, or what the current player can do.

- [ ] **MUST** The action bar never replaces acting on game components. If something can be done by clicking the board, cards or pieces, that is the primary way to do it; buttons only shorten or signal actions.
- [ ] **SHOULD** Reserve action bar buttons for: actions aimed at another player; Pass, End turn, validating an important action and anything time-related; auction or game-specific phases that cannot be played from table components; small exchanges (such as resources) that have no dedicated board space.
- [ ] **SHOULD** Keep to a maximum of 4 buttons plus context so the bar does not overflow on mobile.
- [ ] **SHOULD** Show "round in progress" style information on the table (for example directly under the action bar) or as flavour text of the current action, not as bar content.
- [ ] **MUST** Game buttons never interfere with or override the platform's own use of the bar (for example the controls shown while replaying earlier moves).
- [ ] **SHOULD** Centre the main awaited actions (Play card, End turn, Confirm move).
- [ ] **SHOULD** Place greyed-out (impossible or unauthorised) actions after the main ones, as secondary elements that do not compete visually.
- [ ] **SHOULD** Place cancel, undo and remove actions on the right, visually separated from forward actions, and not stuck against BGA's own buttons.
- [ ] **MUST NOT** put game components, oversized round text, or several rows of competing actions in the bar (shown as "don't" examples).

## 3. Player panels (A.3)

Panels let players and spectators see at a glance who is playing, their colour, score (when available), turn order and gained resources.

- [ ] **MUST** For a 4-player game on mobile, the player panels together never take more than one quarter of the screen.
- [ ] **SHOULD NOT** put extra settings, redundant information or side information (titles, round counters) in the panels.
- [ ] **SHOULD** Panels may hold shortcuts (HTML anchors) to components on the main screen, such as a specific player's board.

## 4. Popups (A.4)

- [ ] **MUST NOT** use any popup that blocks the game flow. This is stated as forbidden.
- [ ] **SHOULD NOT** use automatic popups at all; they are meant for tutorials.
- [ ] **MUST** If a popup is used during a game or replay, it is only for in-between scoring, rounds or stages, and it is skippable.
- [ ] **MUST** Any such popup disappears on demand: a click, a touch, a timer or an on-screen action closes it. The area around the popup should be clickable to close it.
- [ ] **SHOULD** Put gameplay help, hints and scoring tips in the game's wiki space below the game area (the "strategy tips" tab), which is always available and never blocks the view. The community can improve it later.

## 5. Zoom (A.5)

- [ ] **MUST** The default view is fully playable without zooming. Zoom may only ease reading or inspection.
- [ ] **SHOULD NOT** add zoom buttons. They clutter the UI, duplicate browser zoom (Ctrl + mouse wheel or trackpad on desktop, pinch on mobile), and usually signal a layout problem.
- [ ] **SHOULD** Solve legibility with layout and vertical space, for both desktop and mobile orientations.
- [ ] **MUST** If zoom controls are added (rare cases: large secondary boards, very text-heavy cards), they are exactly: `+` zoom in, `-` zoom out, and a home icon that resets to the default view.
- [ ] **SHOULD** *(wiki checklist)* If images blur under browser zoom, use higher-resolution images displayed with CSS `background-size`.

## 6. Tooltips (B.1)

- [ ] **MUST** Tooltip text is translatable.
- [ ] **SHOULD** A tooltip adds information that improves use of the component: what it is, how to use it, when it is useful.
- [ ] **SHOULD NOT** repeat the same information in the same form. A tooltip that is only a slightly larger copy of a card already on screen suggests the component or the tooltip is the wrong size.
- [ ] **SHOULD** Use tooltips to enlarge components whose text or icons are too small to read on a large board, when the size difference is big enough to matter.
- [ ] **MUST** On touch devices (close to half of BGA's players), tooltips open on tap and close when the player taps elsewhere.
- [ ] **SHOULD** *(wiki checklist)* Every graphic element that is not self-explanatory has a tooltip.

## 7. Unavailable actions (B.2)

- [ ] **SHOULD** Show an action that exists but cannot be performed right now as greyed out or disabled.
- [ ] **SHOULD NOT** show a disabled button for an action that is never relevant in the current context; leave it out.

## 8. Confirmation, undo, reset, restart (B.3)

BGA wants play to be fast and fluid. Extra validation steps and redundant undo buttons are treated as friction.

- [ ] **MUST** Communicate consequences through BGA's standard confirmation mechanisms, not a custom flow.
- [ ] **SHOULD** Use Undo, Reset and Restart sparingly, only where they clearly help.
- [ ] **SHOULD** Offer a short Confirm button for impactful, irreversible actions (ending a turn, discarding cards, committing resources).
- [ ] **SHOULD** Prefer a timed confirmation (a "Confirm move" button that disappears after 5 to 8 seconds if nothing changes) over undo at every step.
- [ ] **SHOULD** When the rules allow it, let the player restart the whole turn once all decisions are made: one "Restart turn" control instead of an undo per micro-action.
- [ ] **SHOULD** An "Undo" may be offered when a turn consists of more than 2 actions.
- [ ] **SHOULD NOT** layer Undo on top of Reset (and Confirm); this over-validates.
- [ ] **SHOULD** Treat the need for undo after misclicks as a UI defect to fix (bigger tap targets, clearer highlights, fewer ambiguous clicks).
- [ ] **SHOULD** A user preference for automatic confirmation with a timer is a suggested option (see section 20).

## 9. BGA undo policy

From the community wiki page that the official back-end docs still link to as the policy to follow. The default advice is not to offer undo.

### Never

When restoring situation A from a later situation B:

- [ ] **MUST NOT** change the active player. If player X clicks Undo, player Y must not become active.
- [ ] **MUST NOT** offer undo if more than one player acted between A and B. An undo must never force another player to redo moves.
- [ ] **MUST NOT** offer undo if hidden or private information was revealed between A and B.
- [ ] **MUST NOT** offer undo if a random event with a visible effect happened between A and B (shuffle, dice roll, drawing an element).

### When undo is acceptable

- [ ] **SHOULD** Only consider undo for (a) a misclick that could ruin the player's game, or (b) taking back part of a long, complex series of actions.
- [ ] **SHOULD** For misclicks, consider undo only if several of these hold: the click target is very small or close to others (if only on mobile, offer undo to mobile users only); there is already a later step so undo adds no extra step; the player is in the middle of one game action (for example re-selecting a chess piece before moving); the action is obviously a mistake (then also consider a confirmation first).
- [ ] **SHOULD NOT** add undo if it adds an extra step, or if the action is clear and the target is large.
- [ ] **MUST NOT** let a player undo a bad move that was played deliberately.
- [ ] **SHOULD** For complex turns, ask whether opponents at a real table would let the player take the move back. Then choose: offer undo, do not offer it, or make it a table option.
- [ ] **SHOULD** Prefer client-side undo where possible: keep a selection locally and do not send it to the server until the action is complete (no Undo button needed; the player just selects something else). A client-side state (`setClientState`) can cover multi-step turns.

### Implementation choices

- [ ] **SHOULD** Prefer your own undo (execute the opposite move). The framework snapshot saves the whole game state, fully resets the interface, and provides only one save point.
- [ ] **SHOULD** Use the framework snapshot when moves are hard to reverse.
- Framework snapshot, current form:
  - Enable with `"db_undo_support": true` in `gameinfos.jsonc`. Enabling it on a released game only creates savepoint tables for newly created tables; existing tables may lack them.
  - `undoSavepoint()` requests one snapshot. It only sets a flag: the snapshot is taken when the action's notifications are flushed, so later state transitions in the same action are included. Multi-active states are not supported, including a `GAME` state that runs on into multi-active play before the save happens.
  - `undoRestorePoint()` restores it. The active player must be the one the snapshot was taken for. Afterwards, transition immediately or call `gamestate->reloadState()` before reading cached state values.
  - For a game-specific undo that also removes the reverted log entries, use the framework logs API.
- [ ] **MUST** Because a restore rebuilds the page and calls the front-end `setup` again, all front-end state must be initialised in `setup`, not only in the constructor.
- [ ] **SHOULD** Take save points at the start of a player's turn and each time new information is revealed (dice roll, card draw, anything hidden shown).
- *(legacy)* The wiki example declares `'db_undo_support' => true` in `gameinfos.inc.php`, calls the action with `ajaxcall`, uses `#[CheckAction(false)]` on an `actUndo` action, and adds the button with `addActionButton(..., 'red')`. Use `gameinfos.jsonc`, `bgaPerformAction` and `statusBar.addActionButton` with the `alert` colour instead.

## 10. Text, fonts and translatability (C.1)

- [ ] **MUST** All text is translatable through BGA's translation system. See `translations-and-replay.md`.
- [ ] **MUST NOT** embed words in graphics.
- [ ] **MUST NOT** put critical information inside an image without alternative text.
- [ ] **SHOULD** Use the default BGA font. Introduce another typeface only with a very strong reason and publisher approval.
- [ ] **SHOULD** If a font is changed, use a clean sans-serif, keep good line spacing, and do not cram text.
- [ ] **MUST** Text is readable on a small phone screen.
- [ ] **SHOULD** Use one font consistently across the game; do not mix fonts for theme.
- [ ] **MUST** Font colour meets at least WCAG AA contrast.
- [ ] **SHOULD** Support both left-to-right and right-to-left languages; test alignment and mirroring.
- [ ] **SHOULD** Make sure the font has accented and diacritic characters (é, ñ, ü and so on).
- [ ] **SHOULD** Give most interactive text elements (buttons, tooltips, labels) proper text equivalents for screen readers, and test with a screen reader and on a small screen.
- [ ] **MUST** *(wiki checklist)* Any extra font is freeware, placed in the `fonts` directory, with a `.txt` file holding its licence information next to the font files.

## 11. Highlights (C.2)

- [ ] **MUST** It is clear which actions are awaited from the player. Players must not have to hunt for what to click.
- [ ] **SHOULD** Highlight available options on the table (examples shown: dotted outlines, glows, dimming unavailable components) and make the consequence of a choice visible.

## 12. Button colours, player colours (C.3)

The colour scheme is stated as mandatory.

| Colour | Meaning | `statusBar.addActionButton` colour |
|---|---|---|
| Blue | Advance, confirm, move forward | `primary` |
| Red | Cancel, undo, stop, exit | `alert` |
| White / transparent | Optional or side action, not critical to progress | `secondary` |
| Grey | Disabled, already done, unavailable | the disabled state of any of the three |

- [ ] **MUST** Buttons follow the table above.
- [ ] **MUST** Any other colours come from game components (cards, tiles, tokens, boards), not from UI buttons. Do not tint buttons to match the theme or reuse blue/red/grey for game-specific meanings.
- [ ] **SHOULD** Show usernames in their assigned player colour.
- [ ] **MUST** Player-coloured text stays readable: use outlines or contours (yellow on white is the cited failure) and test against light and dark backgrounds.
- [ ] **SHOULD** Where colour has no rules meaning, support players' preferred colours (`favorite_colors_support` in gameinfos plus `reattributeColorsBasedOnPreferences` in setup). Do not use it when colour determines a role or advantage.

## 13. Sizing and responsiveness (C.4, E.3)

- [ ] **MUST** The main play area stays centred on all devices.
- [ ] **SHOULD NOT** use fixed-width designs; the layout expands and contracts to fit.
- [ ] **SHOULD** Leave margins around the board for comfort and to prevent misclicks on mobile.
- [ ] **SHOULD** On desktop and tablet (horizontal), show the entire board at once when possible.
- [ ] **SHOULD** On mobile (vertical), stack secondary elements (other players' panels, discard piles, extra boards) below the main action zone.
- [ ] **SHOULD** The layout does not break when the player zooms the browser in or out.
- [ ] **MUST** All core components are readable and usable at 100% scale.
- [ ] **MUST** No interactive element (button, token, card, tile) is smaller than 32 x 32 px.
- [ ] **SHOULD** Aim for 40 to 44 px interactive elements.
- [ ] **SHOULD** Leave space between buttons, tokens and cards.
- [ ] **SHOULD NOT** cluster tiny icons; group many options in expandable menus or secondary panels.
- [ ] **SHOULD** When space runs out, use a scrolling area instead of shrinking components.
- [ ] **SHOULD** In tall layouts, give jump links between distant areas (the `bga-jump-to` component is the reference example).
- [ ] **SHOULD** *(wiki checklist)* Test on a real mobile device, or at least in Chrome's small-screen device mode.

## 14. Background and theming (C.5)

- [ ] **MUST** The background never reduces the visibility of components; contrast comes first.
- [ ] **SHOULD** Use a thematic, modern background (a subtle playmat look) instead of the old default wooden floor.
- [ ] **SHOULD NOT** use a pure flat colour; use a slight texture or pattern.
- [ ] **SHOULD** Blur the background slightly; do not make it sharp or detailed.
- [ ] **MUST** Limit theming (background, sounds, fonts) to the game area. Do not restyle BGA framework elements.
- [ ] **SHOULD** *(wiki checklist)* Check the game is readable in dark mode.

## 15. Error feedback to players (D.1)

- [ ] **MUST** An invalid action always gets a response that says why it failed. Silence is never acceptable.
- [ ] **MUST** Every failed action gives its reason immediately.
- [ ] **SHOULD** Give visual feedback (short shake, grey-out, or tooltip).
- [ ] **SHOULD** Give a concise plain-text message, for example that the player lacks resources.
- [ ] **MUST NOT** rely on colour alone (such as red); pair it with an icon or text.

## 16. Game logs (D.2)

- [ ] **MUST** Every major action is logged (card plays, moves, resource changes, eliminations).
- [ ] **MUST** Each entry says who acted and what changed. "Alex drew 2 cards" is right; "Card drawn" or "+2 points" alone is wrong.
- [ ] **MUST** Any graphic shown in the log has alternative text.
- [ ] **MUST** Graphics in the log are sized so they do not disturb the reading flow.
- [ ] **SHOULD** Use icons, colours and formatting so entries can be scanned quickly.
- [ ] **SHOULD** Group small simultaneous actions into one line.
- [ ] **SHOULD** Log automated actions clearly too (mostly actions triggered automatically when there is no other choice).
- [ ] **SHOULD NOT** produce walls of text; use short structured entries.
- [ ] **MUST** *(start-real-project)* Notifications are clear enough that a turn-based player who did not watch the opponents can tell what happened.
- [ ] **SHOULD** *(wiki checklist)* Meaningful messages, but not too many: more log entries slow loading.
- [ ] **MUST** Endgame logs summarise the major actions that led to the result.
- [ ] **SHOULD** *(wiki)* Write log messages in the present tense, gender-neutral, with correct punctuation and capitalisation.

## 17. Animation and timing (D.3)

- [ ] **SHOULD** Animate to explain what moved, where it went and why it matters (cards sliding to a hand, tokens moving, scores counting up).
- [ ] **SHOULD** Regular animation duration: 0.5 s.
- [ ] **SHOULD** Maximum animation duration: 0.8 s.
- [ ] **SHOULD NOT** animate trivial or repetitive updates one by one; batch or summarise them.
- [ ] **SHOULD NOT** use excessive bouncing, glowing or looping animations.
- [ ] **MUST** Animations work in replays: they play at a minimum speed and can be skipped (see section 21).
- [ ] **MUST** *(wiki checklist)* Give the player extra thinking time when their turn starts, using `giveExtraTime()`. Without it, real-time players run out of clock on default settings.
- [ ] **SHOULD** *(wiki checklist)* Test in real-time mode.

## 18. Sound (D.4)

BGA already has default sounds for default actions, and users control sound from their profile. A game-specific sound is an optional finishing touch.

- [ ] **MUST** Volume is lower than the BGA default; never surprise players with loud audio.
- [ ] **MUST NOT** add long or looping soundtracks during play. Sounds are short and purposeful.
- [ ] **MUST** Every sound is paired with a visual cue. No action depends on audio alone; the game is fully understandable in silence.
- [ ] **SHOULD** *(wiki checklist)* Put sound files in the `sounds` directory.

## 19. Accessibility and colour blindness (E.1, E.2)

- [ ] **MUST** Colour is never the only way to tell elements apart. Every component that depends on colour has a second identifier (icon, texture, shape, symbol, outline, pattern).
- [ ] **SHOULD** Pawns and tokens: a unique shape, symbol or outline per colour.
- [ ] **SHOULD** Cards and suits: a small corner icon or a pattern.
- [ ] **MUST** Contrast ratio at least 4.5:1; all text and icons meet WCAG AA.
- [ ] **MUST** Player colours use outlines, borders or contrasting strokes so names and pieces stay visible on light and dark backgrounds.
- [ ] **SHOULD NOT** use flashing or rapidly alternating visuals.
- [ ] **SHOULD** Label buttons, icons and interactive elements with text or tooltips so screen readers can interpret them.
- [ ] **SHOULD NOT** depend on fine detail, subtle shading or slight colour variation to distinguish pieces; use bold shapes, clear outlines and strong contrast.
- [ ] **SHOULD** Colour-blind support is a suggested user preference (see section 20).

## 20. Settings and preferences (E.4)

- [ ] **MUST** All game settings live in BGA's standard settings menu. Custom settings menus exist in older games and are being phased out.
- [ ] **MUST NOT** duplicate existing BGA controls with a custom settings UI; reuse the platform's controls.
- [ ] **SHOULD** Offer per-game options only where relevant. Examples given: animation speed (activated / none), tooltip detail (compact / full), sound effects (on / off).
- [ ] **SHOULD** Define user preferences in `gamepreferences.jsonc`. They must not affect the rules.

## 21. Endgame and replays (F.1)

- [ ] **MUST** No blocking popups in replays.
- [ ] **MUST** Animations are replay-compatible: minimum speed and skippable.
- [ ] **MUST** Logs and highlights stay in sync with each replayed action.
- [ ] **MUST** Final scoring, transitions and highlights display correctly in a replay, with the same information as live.
- [ ] **SHOULD** Scale the end-of-game reveal to the game's length: a long game deserves a staged reveal; a 2-minute luck game can show the score at once. Do not rush the ending of a long game.
- [ ] **SHOULD** Use one synchronous notification per scoring step and `displayScoring` to animate points, in the player's colour, over the element that grants them.
- [ ] **MUST** *(official 10-point list)* The endgame shows a score breakdown and the replay option.

## 22. Refresh and continuity (F.2)

- [ ] **MUST** After a browser refresh the game returns to exactly the same state, with nothing missing or corrupted.
- [ ] **MUST** Temporary UI indicators (whose turn, pending actions, selected components) are restored automatically.
- [ ] **MUST** The server is the source of truth. Never keep critical state only in client memory.
- [ ] **MUST NOT** depend on session continuity. BGA may disconnect and reconnect players at any time.
- [ ] **MUST** *(start-real-project)* After a notification's animation, the display matches what a page refresh would show.

## 23. Technical error handling (F.3)

- [ ] **MUST** Handle delays, disconnects and dropped actions without breaking the game flow.
- [ ] **MUST** Invalid input never crashes the game or corrupts its state.
- [ ] **SHOULD** Give developers precise error details in the console.
- [ ] **SHOULD** Give players short, friendly messages saying what went wrong and what to do next.
- [ ] **MUST NOT** show raw server logs or stack traces to players.
- [ ] **MUST** Contain an error to the affected action; one failed request never blocks the whole table.
- Back-end exception types: `Bga\GameFramework\UserException` for a move the rules forbid (translated message shown to the player), `SystemException` for unexpected failures (details logged, hidden from the player), `VisibleSystemException` for unexpected failures whose message helps a bug report. Throwing any of them rolls back the request's database changes and queued notifications.

## 24. Code: general

- [ ] **SHOULD** Code is easy to read: clearly named functions and variables, comments where needed.
- [ ] **SHOULD** Everything in the code is in English.
- [ ] **SHOULD** Another developer can take over the project and understand it.
- [ ] **MUST** *(wiki checklist)* Copyright headers in all source files carry your name.
- [ ] **MUST** *(wiki checklist)* Remove unnecessary `console.log` and other tracing from JavaScript (the minifier removes `console.log` but not `console.error`) and unnecessary debug logging from PHP.
- [ ] **SHOULD** *(wiki checklist)* Remove unneeded files from the project root (a `misc` folder can hold some).

## 25. Code: front end

- [ ] **MUST** JS and CSS are the files BGA actually runs. Generated code (TypeScript, SCSS) is tolerated only if both the sources (in a `src` folder) and the built files are provided, ideally with the build tooling.
- [ ] **SHOULD NOT** minify the built file; a successor may work on the built file directly.
- [ ] **MUST NOT** use `.tpl` template files or `view.php` in new projects (deprecated and forbidden).
- [ ] **MUST** Send a player action to the server (`bgaPerformAction`; *legacy* `ajaxcall`) only in direct response to a user's action in the interface. Never trigger it programmatically: not in loops, callbacks, notification handlers, `onEnteringState`, `onUpdateActionButtons` or `onLeavingState`. Doing so causes race conditions and breaks replays and tutorials.
  - Exception from the wiki checklist: a timed no-op move (for example when the player has a single choice but skipping would leak information). The timer must cancel itself if the state changes automatically, as it does in a replay.
- [ ] **MUST** Update the interface from notifications, not from the return value of the action call (replays only re-send notifications).
- [ ] **SHOULD** *(wiki checklist)* Prefix all your CSS classes with a short game-specific prefix (for example a trigram) to avoid clashing with framework classes: `vla_selected`, not `selected`.
- [ ] **SHOULD** *(wiki checklist)* Keep TypeScript and SCSS sources in `src`, not in `modules`, because `modules` is deployed to production and only the compiled files are needed there.

## 26. Code: back end

- [ ] **SHOULD** Game name and option names are capitalised.
- [ ] **MUST NOT** use undocumented framework functions. They can change or disappear without notice. Documented functions are kept stable where possible and changes are announced.
- [ ] **MUST NOT** override framework functions. Write a wrapper with a different name that calls the framework function (for example `myGameGetPlayerNameByNo` calling `getPlayerNameByNo`).
- [ ] **SHOULD** Namespace classes following PSR-4 so BGA autoloads them with no `require`. A class `PowerCardManager` in a `PowerCard` folder lives at `<mygame>/PowerCard/PowerCardManager.php` (in the current layout, under `modules/php/`), starts with `declare(strict_types=1);` and `namespace Bga\Games\<mygame>\PowerCard;`.
- [ ] **SHOULD NOT** use `.action.php`; use action auto-wiring.
- [ ] **MUST** Every action function validates all of its input. To avoid duplication it can reuse the state's argument function (for example, reject a card id that is not in the list of selectable ids the arg function produced) and throw a user exception.
- [ ] **MUST NOT** use `@` to suppress errors from a function call.
- [ ] **MUST** *(wiki checklist)* Implement game progression (`getGameProgression()`); mark states with `updateGameProgression: true` where it should refresh.
- [ ] **MUST** *(wiki checklist)* Implement the zombie method for every state (the suggested baseline is a random legal move via the normal action function).
- [ ] **MUST** *(wiki checklist)* Define and update meaningful statistics (total points, points per source, and so on).
- [ ] **MUST** *(wiki checklist)* Implement tie-breaking with the auxiliary score (`bga->playerScoreAux`) and describe the tie-breaker in the game metadata.
- [ ] **MUST** Notifications are sent only from action methods, `onEnteringState`, or `setupNewGame` after players are initialised. Constructors and read-only methods such as a state's `getArgs` must not send notifications.
- *(legacy)* The wiki adds a naming rule: state functions prefixed `st`, argument functions prefixed `arg`, action functions prefixed `act`. The official page no longer lists it; current projects use state classes (`getArgs`, `onEnteringState`, `zombie`) and `act...` action methods.

## 27. Code: database

- [ ] **MUST NOT** modify the schema of BGA's default tables (`player`, `global`, `stats`, `gamelog`, and tables prefixed `bga_`), and do not query them directly in game code; use the framework APIs.
- [ ] **MUST NOT** *(wiki checklist)* manage transactions yourself or run statements that cause an implicit commit during normal play: schema changes and `TRUNCATE` included.
- [ ] **SHOULD** Store only dynamic data in the database; keep static data in PHP.
- [ ] **MUST NOT** store translatable strings in the database; store a code and map it to the translatable string in PHP.
- [ ] **SHOULD** One Manager class per table; only that class runs SQL against it.
- [ ] **SHOULD** *(wiki checklist)* Design the schema to be enough for the whole game and for likely expansions. Changing it after release, even in alpha, is hard.

## 28. Assets and performance

- [ ] **MUST** All interface images are in the `img` directory; file names contain no spaces or parentheses.
- [ ] **MUST NOT** use any image larger than 4096 x 4096 px (fails on mobile).
- [ ] **MUST** Combine multiple images (cards and so on) into CSS sprite sheets.
- [ ] **MUST** *(wiki checklist)* No leftover unused images in `img`. Everything at the root of `img` is preloaded by every player; images in subdirectories are not preloaded by default.
- [ ] **SHOULD** Use WebP wherever possible; SVG for icons; JPEG for large images without transparency; PNG for transparent sprites.
- [ ] **SHOULD** Use no more than about a dozen image files, each no larger than 2 MB (official recommendation).
- [ ] **MUST** *(wiki checklist)* Each image at most 4 MB; total at most 15 MB. Above 15 MB needs a justification written into the alpha request.
- [ ] **MUST** *(wiki checklist)* The game works with minified JS and CSS (test with the "Use minified JS" and "Use minified CSS" buttons on the manage game page, after committing in Studio).
- [ ] **MUST** *(wiki checklist)* The game works in Chrome and Firefox. Edge and Safari are strongly recommended.
- [ ] **MUST** *(wiki checklist)* The game is tested as a spectator: all public information visible, no private information.

## 29. Game content rules

- [ ] **MUST** Only variants from the official rules. No house rules.
- [ ] **MUST** Have a licence for any expansion you add.
- [ ] **SHOULD** An official solo mode with its own rules may be implemented.
- [ ] **MUST** Free text typed by a player and visible to others is recorded with `logTextForModeration` so it can be reported.

## 30. Forbidden things at a glance

1. Popups that block the game flow.
2. `.tpl` files and `view.php` in new projects.
3. Overriding framework functions; using undocumented framework functions.
4. `@` error suppression in PHP.
5. Programmatic calls to `bgaPerformAction` / `ajaxcall`.
6. Critical game state held only on the client.
7. Words baked into images; critical information in images without alt text.
8. Colour as the only distinguishing feature.
9. Sound as the only signal for an action; loud audio; looping soundtracks.
10. In-game logos or branding that are not part of the game.
11. Custom settings menus outside the standard BGA settings.
12. Re-purposing the blue/red/white/grey button colours.
13. Interactive elements under 32 x 32 px.
14. Raw stack traces or server logs shown to players.
15. Undo that changes the active player, crosses another player's action, or follows revealed hidden information or a visible random event.
16. Modifying or directly querying BGA's internal tables; manual transactions or implicit-commit SQL during play.
17. House rules and unlicensed expansions.
18. Using a notification name reserved by the framework (list in `translations-and-replay.md`).

## 31. The official 10-point pre-release UX checklist

Published as version 1.0.0. Admins use it as the basic UX validation.

1. [ ] Layout centres and scales on all devices.
2. [ ] Action bar has at most 4 buttons and never replaces components.
3. [ ] Tooltips are clear, translatable and useful.
4. [ ] Buttons follow BGA standards (blue = forward, red = cancel).
5. [ ] No blocking popups mid-game.
6. [ ] Animations are quick, smooth and informative.
7. [ ] All tap and click targets are at least 32 px.
8. [ ] Colour-blind-safe icons are in place.
9. [ ] Endgame shows a breakdown and the replay option.
10. [ ] Game state restores cleanly after a refresh.

The fuller pre-release checklist (licence, metadata, server, client, testing, cleanup) is in `lifecycle-licensing-release.md`.

## 32. Unclear / verify

- **Image size limits disagree.** The official game-art page recommends about a dozen files of at most 2 MB each. The wiki pre-release checklist allows 4 MB per image and 15 MB in total. Staying within the stricter official figure satisfies both.
- **Undo guidance has two voices.** The official UX page says an Undo "can" be offered when a turn has more than 2 actions and prefers one Restart-turn control. The wiki undo policy says not to offer undo as a default and lists hard prohibitions. They do not conflict, but the hard prohibitions come only from the wiki page (which the official back-end docs link to as the policy).
- **Undo button colour.** The wiki example styles the Undo button red with custom CSS and floats it right. Red for undo matches the official scheme; use the `alert` button colour instead of custom CSS.
- **`st` / `arg` / `act` prefixes** appear only in the wiki copy of the code guidelines. Whether admins still check them is not stated.
- **"Minimum speed" for replay animations** is not quantified anywhere in the docs read.
- **Checklist date.** The official page dates the 10-point list Oct 10, 2025; the wiki copy says May 22, 2026. The ten items are identical.
- **Popups for tutorials.** The docs say automatic popups "should be reserved for tutorials" but do not say whether that means BGA's tutorial system or a game's own first-play help.
- **Zoom-in symbol.** In the official text the plus sign for zoom in is partly lost in formatting; the wiki copy confirms `+`, `-` and a home icon.

## 33. Sources

Official (current):

- https://doc.studio.boardgamearena.com/framework-documentation/guidelines/
- https://doc.studio.boardgamearena.com/framework-documentation/guidelines/code/
- https://doc.studio.boardgamearena.com/get-started/start-real-project/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/ (undo, exceptions, colour preferences, moderation)
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/notify/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-database-model/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-art/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/actions/

Community wiki (older, may be outdated):

- https://en.doc.boardgamearena.com/BGA_Studio_Guidelines
- https://en.doc.boardgamearena.com/BGA_Undo_policy
- https://en.doc.boardgamearena.com/Pre-release_checklist
- https://en.doc.boardgamearena.com/Translations
