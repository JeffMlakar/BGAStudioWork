# Translations and replay on BGA Studio

Two framework systems that constrain how every string and every UI update is written. Both are checked before a game leaves alpha: untranslatable text and broken replays are common review failures.

Where the current official docs and the older community wiki disagree, the official docs are followed. Wiki-only material is marked *(wiki)*; older API forms are marked *(legacy)*.

## Contents

Part A: Translations

1. [How translation works](#1-how-translation-works)
2. [Quick reference: which marker where](#2-quick-reference-which-marker-where)
3. [PHP side](#3-php-side)
4. [Translating notification and state arguments (`i18n`)](#4-translating-notification-and-state-arguments-i18n)
5. [JavaScript side](#5-javascript-side)
6. [What must not be done](#6-what-must-not-be-done)
7. [Plurals, gender and tense](#7-plurals-gender-and-tense)
8. [English source string style](#8-english-source-string-style)
9. [What to mark and what not to mark](#9-what-to-mark-and-what-not-to-mark)
10. [How strings are extracted](#10-how-strings-are-extracted)
11. [Testing translations](#11-testing-translations)
12. [Changing strings after release](#12-changing-strings-after-release)
13. [Translation checklist](#13-translation-checklist)

Part B: Replay

14. [How replay works](#14-how-replay-works)
15. [The modes and how to detect them](#15-the-modes-and-how-to-detect-them)
16. [What a game must do so replays work](#16-what-a-game-must-do-so-replays-work)
17. [Notifications versus state](#17-notifications-versus-state)
18. [Notification timing in replays](#18-notification-timing-in-replays)
19. [Preview videos](#19-preview-videos)
20. [Tutorials depend on replays](#20-tutorials-depend-on-replays)
21. [Replay checklist](#21-replay-checklist)

Closing

22. [Unclear / verify](#22-unclear--verify)
23. [Sources](#23-sources)

---

# Part A: Translations

## 1. How translation works

- The game is written in English only. English is the source language for every string, and the strings must match the English edition of the game.
- The server never translates. PHP sends English strings to the browser, and the browser replaces each one with the player's language if a translation exists. This is why one notification can serve players with different languages.
- The developer's job is only to (a) mark each translatable string so the scanner finds it, and (b) say how strings and arguments combine.
- Translations are written by the BGA player community once the game reaches **beta**. You do not supply translations.
- A string that is not wholly inside a translation marker is invisible to the scanner and will stay English forever.

## 2. Quick reference: which marker where

| Where the string appears | How to mark it | Who displays the translation |
|---|---|---|
| Notification log message (PHP) | `clienttranslate('...')` | Framework, automatically |
| State `description` / `descriptionMyTurn` (PHP) | `clienttranslate('...')` | Framework, automatically |
| Game material names and texts defined in PHP | `clienttranslate('...')` at the definition | Your JS, with `_(value)`; or the framework if the value is a notification argument listed in `i18n` |
| A notification or state argument whose value is text | `clienttranslate('...')` on the value, plus the argument name in `i18n` | Framework, automatically |
| Error for a forbidden move (PHP) | `clienttranslate('...')` inside a `UserException` | Framework, automatically |
| Unexpected or technical error (PHP) | Not translated | n/a |
| Any text produced in JavaScript (buttons, tooltips, dialogs, labels) | `_('...')` | `_()` returns the translated text |
| Table option names and value labels (`gameoptions.jsonc`) | Nothing; marked for translation automatically | Main site |
| User preference names and value labels (`gamepreferences.jsonc`) | Nothing; marked automatically | Main site |
| Statistic names and labels (`stats.jsonc`) | Nothing; added to the translation system automatically | Main site |
| *(legacy)* Options and statistics declared in PHP files | `totranslate('...')` | Main site |

## 3. PHP side

### 3.1 `clienttranslate($string)`

- Returns its input unchanged. It does nothing at run time; it is only a marker the scanner looks for.
- Use it for state descriptions, names and texts in game material, notification messages, and notification arguments that need translation.
- The scanner collects the **literal** inside the call. Mark the literal where it is defined.

```php
// Wrong: the literal is outside the marker, so the scanner never sees it.
$message = 'A new round begins';
$this->bga->notify->all('roundStarted', clienttranslate($message));

// Right: the literal is inside the marker.
$message = clienttranslate('A new round begins');
$this->bga->notify->all('roundStarted', $message);
```

Also wrong: `clienttranslate(sprintf('... %s ...', $x))`, or any expression that builds the string inside the call.

### 3.2 Placeholders

- Variable parts are written as `${name}` placeholders and supplied as arguments. Supply every argument the message references.
- Use **single-quoted** PHP strings for anything containing `${...}`. In a double-quoted string PHP interpolates the placeholder before the client ever sees it.
- Numbers and other variable values go in the arguments, never in the string.

```php
$this->bga->notify->all('gainGems', clienttranslate('${player_name} gains ${count} gem(s)'), [
    'player_name' => $this->getPlayerNameByNo($playerNo),
    'count' => 2,
]);
```

### 3.3 State descriptions

`description` and `descriptionMyTurn` in a state class constructor are wrapped in `clienttranslate`. They use the framework placeholders `${actplayer}` and `${you}` plus any argument returned by the state's argument function. Text arguments are translated with the same `i18n` mechanism as notifications (section 4).

### 3.4 Game material

Define names once, marked, in PHP:

```php
$this->cardTypes = [
    1 => ['name' => clienttranslate('Fire Dragon')],
];
```

The client translates such a value with `_(card.name)`. This works because the English literal was marked somewhere in the project, even though `_()` here receives a variable.

Do not store translatable strings in the database. Store a code and map it to the marked string in PHP.

### 3.5 Errors

- Expected rule violation: `throw new UserException(clienttranslate('Choose a card before continuing'));` (`Bga\GameFramework\UserException`). The player sees the translated message.
- With arguments, wrap the message and its arguments in a `NotificationMessage`:

```php
throw new UserException(new NotificationMessage(
    clienttranslate('Choose exactly ${count} cards'),
    ['count' => $requiredCount],
));
```

- `SystemException` and `VisibleSystemException` carry technical messages: leave them untranslated.

### 3.6 Options, preferences and statistics

- Current projects declare these in `gameoptions.jsonc`, `gamepreferences.jsonc` and `stats.jsonc`. The official docs say the name and label strings there are marked for translation automatically.
- These strings are shown on main-site pages (table creation, statistics), so they go into the main site's translation file with a per-game prefix, not into the game's own file. *(wiki)*
- Consequence: if the game interface itself needs the identical string, declare it again in game code inside `clienttranslate()` (or `_()`), otherwise the in-game copy has no translation. *(wiki)*
- *(legacy)* In projects that declare options and statistics in PHP, those strings are wrapped in `totranslate()`, not `clienttranslate()`.

## 4. Translating notification and state arguments (`i18n`)

### 4.1 The `i18n` key

The message itself is translated automatically. An argument whose value is text is translated only if its name is listed under the `i18n` key of the same argument array, and the English value was marked with `clienttranslate`.

```php
$this->bga->notify->all('scoreCard',
    clienttranslate('${player_name} scores ${points} point(s) with ${card_name}'), [
        'player_name' => $this->getPlayerNameByNo($playerNo),
        'points'      => $points,
        'card_id'     => $cardId,                       // stable id for client logic
        'card_name'   => $this->cardTypes[1]['name'],   // marked where defined
        'i18n'        => ['card_name'],
    ]);
```

Rules:

- `i18n` holds argument **names**, not values.
- Never list player names in `i18n` (`player_name`, or any argument that is really a player name such as `other_player`). Never translate numbers.
- Keep stable identifiers separate from display values. Client logic identifies the card by `card_id`, never by `card_name`.
- To colour player names in the log, pass matching pairs: `player_name` with `player_id`, `player_name2` with `player_id2`, and so on. These hold player IDs even when the game otherwise uses player numbers.
- The same mechanism applies to state-description arguments.

### 4.2 Lists

An array argument listed in `i18n` is translated entry by entry. A `separator` entry says how to join them:

```php
'resourceNames' => [clienttranslate('Wood'), clienttranslate('Stone'), clienttranslate('Gold')],
'i18n'          => ['resourceNames'],
'separator'     => ['resourceNames' => 'and'],
```

- `and` / `or` give a comma-separated list with a localised final conjunction.
- Any other value (for example `' / '`) joins every entry with exactly that string, spaces included.

### 4.3 Nested fragments

An argument can itself be a small message with `log` and `args` keys; the client formats it recursively, and it can have its own `i18n`:

```php
'tile_label' => [
    'log'  => clienttranslate('${kind} (${number})'),
    'args' => ['kind' => clienttranslate('Garden'), 'number' => $n, 'i18n' => ['kind']],
],
```

Use this for a reusable sub-phrase, not to assemble a sentence from word fragments (section 6).

### 4.4 Private variants and decorators

- A player can get different log text by placing a `NotificationMessage` under `_private` for that player. With default settings its fields are referenced as `${_private.field}`; with private merging enabled (`alwaysMergePrivate()` or `'_merge_private' => true`) as `${field}`. Its own `i18n` list works as usual.
- A notification decorator (`$this->bga->notify->addDecorator(...)`, or a `decorateNotifArgs` method on the game class) can add a repeated argument and append its name to `$args['i18n']`.
- *(legacy)* `notifyAllPlayers` and `notifyPlayer` on the game class are deprecated and bypass decorators. Use `$this->bga->notify->all` and `->player`.

### 4.5 Log history

After a page reload, old notifications only rebuild the log. They are stripped of arguments except `player_id`, `i18n` and those the message references. If custom log formatting needs another field, name it under `preserve` in the PHP arguments (for example `'preserve' => ['tileType']`).

## 5. JavaScript side

### 5.1 `_()`

- Wrap every string the client displays in `_()`: `_('Play card')`. With a literal, the scanner registers the string and `_()` returns its translation.
- With a variable (`_(args.my_message)`, `_(card.name)`), `_()` looks up the translation of whatever English string the variable holds. That only works if the same English literal is marked somewhere in the project: in PHP with `clienttranslate()` or in JS with `_()`.
- Required for button labels, tooltip texts (`addTooltip` help and action strings), dialog titles and messages, and text placed in templates (`${_('Your message to translate')}`).
- An empty string needs no marker.

### 5.2 Parameters

Translate the whole sentence, then substitute:

```js
const text = _('You can pick ${p} cards and discard ${d}')
    .replace('${p}', '2').replace('${d}', '4');
```

Framework alternatives: `this.bga.gameui.format_string_recursive(log, args)` (the function that formats notification logs), or *(legacy)* `dojo.string.substitute`.

### 5.3 Formatting without HTML in the source string: `bga_format`

`bga_format(translatedString, replacements)` turns Markdown-like delimiters into HTML after translation, so translators never see tags.

```js
bga_format(_('You receive a *special* _tile_'), {
    '*': (t) => '<b>' + t + '</b>',  // function: return value replaces text and delimiters
    '_': 'tile-name',                // string: text is wrapped in <span class="tile-name">
});
```

- The string must still go through `_()`.
- Good delimiters are `*` and `_`; other single characters work if they will be clear to a translator.

### 5.4 Escape sequences

Never put `\n`, `\t` or similar escape sequences in a JavaScript string to translate. Doing so breaks the translation bundle and **all** of the game's JavaScript translations fail. Use HTML markup instead.

### 5.5 Other helpers

- `_('$locale')` returns the current user's language code (`en`, `fr`, ...). *(wiki, described there as undocumented)*
- A string containing `$${value}` (for example `'You gain $${value}.'`) appears to get the currency sign moved to the localised position. Only observed with an argument named `value`. *(wiki, undocumented; do not rely on it)*
- `__()`: not described in any of the docs read for this file. See section 22.

## 6. What must not be done

1. **No concatenation of translated fragments.** Word order differs between languages. Wrong: `clienttranslate('First part, ') . $x . ' ' . clienttranslate('second part')`. Right: one string, `clienttranslate('First part, ${x} second part')` with `['x' => $x]`.
2. **No punctuation added outside the marker.** Wrong: `_('Pick') + ':'`.
3. **No building of a string inside the marker** (`sprintf`, concatenation, interpolation, a variable).
4. **No double-quoted PHP strings with `${...}`.**
5. **No composing of sentences out of translated words through `${}` arguments.** Arguments are for numbers, names and self-contained items. Using them to glue sentence parts creates untranslatable grammar.
6. **No near-duplicates.** `'play a card'` and `'Play a card'` are two strings to translate. Reuse the exact same string, same case.
7. **No short context-free strings** where avoidable; translators cannot tell what they mean. You can add a context comment in the translation tool (as an English-to-English entry) if you are the developer.
8. **No words inside images.** Use text-free art and overlay translatable text; ask the publisher for text-free files plus the English originals as the source text. The `bga-autofit` library exists to fit translated text into card spaces.
9. **No player names or numbers in `i18n`**, and no `_('42')`.
10. **No translatable strings stored in the database.**
11. **No HTML rendering in PHP log messages.** Keep messages as text and render on the client.
12. **No elaborate sentences.** Instead of "With the effect of ZZZ, player XXX gains a new YYY", write "ZZZ: XXX gets YYY".

## 7. Plurals, gender and tense

**Plurals.** No plural-form mechanism is described in the docs. The stated convention is one string for both cases: `'${player_name} gets ${count} coin(s)'` (or `coin/s`), never separate singular and plural strings. Likewise `'Winner(s)'` instead of `'Winner'` plus `'Winners'`. Showing an icon instead of the noun avoids the issue altogether.

**Gender.** *(wiki)*

- Avoid gender-specific wording.
- No subject pronouns (he, she). Use `${player_name}` or "player". Avoid singular "they" too, since it does not carry over to languages such as French; say "players".
- No "he/she" or "s/he".
- A pronoun replacement system exists but only for possessives (his, her, their), and it will also rewrite a "his" that refers to a game character, not the player. For a character, write "their" or drop the possessive ("the troops").
- Better still, rephrase without a possessive: "returns card to the hand".

**Tense.** Present, not past: "player gets wood", not "player got wood". The pre-release checklist checks this for notifications.

## 8. English source string style

Follow the published English rulebook and components for style and capitalisation. Final-period rules: *(wiki)*

| Kind of text | Final period? |
|---|---|
| Button labels, section titles, menu items, links that trigger an action | No |
| Anything that is not a full sentence | No |
| Current action in the status bar (state descriptions) | No |
| Full sentences that can be chained with others (explanations, descriptions) | Yes |
| Isolated tooltips and short sentences | Either, but consistent across the game |
| Game logs | Either, consistent; no period usually preferred |
| Error messages | Either, consistent; mandatory if the message has more than one sentence |

General rule: a sentence standing alone in its interface space takes no period; a sentence that is or could be followed by another in the same space takes one.

## 9. What to mark and what not to mark

Mark:

- every text a player can see during normal play, including tooltips, card texts and error messages for forbidden moves.

Do not mark:

- errors that should never happen (unexpected errors);
- player names;
- proper names of characters or places, in some cases (ask the publisher);
- numbers;
- internal keywords;
- game element names that need no translation (a monster called "Zzzzz").

## 10. How strings are extracted

- BGA's translation tool does a full scan of the project's code for the markers (`_()`, `clienttranslate()`, and the legacy `totranslate()`), and collects the string literal inside each.
- Names and labels in `gameoptions.jsonc`, `gamepreferences.jsonc` and `stats.jsonc` are picked up automatically.
- To see exactly what translators will get, run **Dry run build** on the project's manage game page; its "Scan translations" section lists every extracted key. Run a spell checker over that list.
- Identical strings are one entry, so reuse saves translator work and gives new uses instant translations.
- For two projects sharing most of their code (a base game and a standalone sibling), BGA has an experimental feature to reuse the base project's translations. Ask through Studio support. *(wiki)*

## 11. Testing translations

On Studio:

- Turn on **Dummy translations** in the debug toolbar of a Studio table (it may be under the toolbar's settings menu). The view reloads and every translatable text is wrapped in «guillemets». Any player-visible text without them is missing a marker.
- *(wiki)* The same effect by adding `&dummyTranslations` to the table URL.
- Check everything: status bar, buttons, logs (including arguments such as card names), tooltips, dialogs, player panels, end-of-game scoring, error messages.
- Run **Dry run build** and read the "Scan translations" list.

On production:

- Real translation starts at beta.
- View a table in a given language by appending `&lang=<code>` to the URL (for example `&lang=es`). *(wiki)*
- Check right-to-left layout and that the font has the accented characters translations will use (see `guidelines.md`, section 10).

## 12. Changing strings after release

Changing a marked string throws away all its community translations.

- English typo only: correct the English translation of the string in the translation tool; leave the source string alone.
- Meaning changed: change the source string, deliberately invalidating the translations.
- Similar string already in the game: reuse it verbatim.

## 13. Translation checklist

1. [ ] Every notification message, state description and forbidden-move error is a single-quoted literal inside `clienttranslate()`.
2. [ ] Every text argument is marked where defined and named in `i18n`; no player names or numbers in `i18n`.
3. [ ] Every client-side string goes through `_()`.
4. [ ] No concatenation, no punctuation outside markers, no `\n` or `\t` in JS strings.
5. [ ] One string per meaning: `(s)` for plurals, identical case for repeats.
6. [ ] Present tense, gender-neutral, period rules applied consistently.
7. [ ] No text in images.
8. [ ] Strings shared between options/statistics and the game UI are also declared in game code.
9. [ ] Dummy translations show guillemets on all visible text.
10. [ ] The Dry run build "Scan translations" list has been read and spell-checked.

---

# Part B: Replay

## 14. How replay works

The framework manages replays. A replay is a recording, not a re-simulation:

1. When a game starts, the game's static files (JS, CSS, images and so on) as they are at that moment are archived.
2. Every notification sent to browsers during the game is appended to the archive.
3. To replay, the browser loads the archived static files and the notifications are sent to it again in order.

Consequences:

- No PHP game logic runs during a replay, and no player action is sent to the server.
- The only thing that can change the display in a replay is a notification handler.
- A replay runs against the client code of the version the game was played on.

Replays are available on Studio too (there can be a delay after the game before one is available).

## 15. The modes and how to detect them

| Situation | Detection in JS |
|---|---|
| "Replay from this move" inside a live game (player clicked a log entry) | `typeof g_replayFrom != 'undefined'` (`globalThis.g_replayFrom` holds the replay number, and is not set otherwise) |
| Archive mode: replay of a finished game | `g_archive_mode` is true |
| Tutorial mode (an archive replay with added comments) | `globalThis.g_tutorialwritten` is an object (undefined otherwise) |
| Fast-forward: animations must be skipped | `this.bga.gameui.instantaneousMode` is true |
| Should animations play at all? | `this.bga.gameui.bgaAnimationsActive()` returns false in instantaneous mode or when the browser tab is not displayed |
| Preview video recording | URL query parameter `target=video` |

"Replay from move #20" replays the whole game from the start: moves 0 to 19 in instantaneous mode, moves 20 onward at normal speed. So every notification handler must work both instantly and animated.

A common read-only test combines spectator, in-game replay and archive:
`this.bga.players.isCurrentPlayerSpectator() || typeof g_replayFrom != 'undefined' || g_archive_mode`.

## 16. What a game must do so replays work

1. **Update the interface only through notifications.** Do not change the display from the callback or promise of the action call (`bgaPerformAction`, legacy `ajaxcall`). In a replay there is no action call, so that code never runs.
2. **Never send an action programmatically.** `bgaPerformAction` is called only in direct response to the user: not in loops, callbacks, notification handlers, `onEnteringState`, `onUpdateActionButtons` or `onLeavingState`. Otherwise you get race conditions and broken replays and tutorials.
   - Exception *(wiki checklist)*: a timed no-op move (the player has one choice, and skipping the turn would reveal that). The timeout must cancel itself when the state changes automatically, as it does during a replay.
3. **Each handler must leave the display exactly as a page refresh would show it** at that point. The display after the animation equals the display built from `getAllDatas`.
4. **Handlers must work in instantaneous mode.** A handler that returns a Promise must resolve it immediately when animations are not active. BGA's own animation helpers (bga-animations, bga-cards, bga-dice, `slideToObject` and similar) and `this.bga.gameui.wait(ms)` handle this themselves; custom animations must check `instantaneousMode` / `bgaAnimationsActive()`.
5. **No blocking popups.** Replays must run without interruption. Guard optional dialogs, for example with `if (!g_archive_mode)`. Popups are only allowed between rounds or for scoring and must be skippable.
6. **Animations play at a minimum speed and are skippable.**
7. **Logs and highlights stay in sync** with each replayed action.
8. **End-of-game scoring displays correctly in replay**, with the same information as live. Drive it with notifications (one synchronous notification per scoring step), not with client-only logic.
9. **Keep notification payloads compatible between versions** if tutorials exist (section 20).
10. **Stay under the packet limit:** each serialized notification packet is limited to 128 KiB in normal play; several notifications can share one packet. Send only the changes the interface needs.

## 17. Notifications versus state

| | Notifications | State (`getAllDatas`, state arguments) |
|---|---|---|
| Purpose | Describe each change as it happens | Describe the whole current situation |
| Used by | Live play, replay, tutorials, preview videos | Page load, refresh, reconnection, undo restore |
| In a replay | The entire replay | Not used after the archived start |
| After F5 | Old ones rebuild the log only; normal handlers are not called | Rebuilds the board |

Rules that follow:

- The server is the source of truth. Anything shown must be reachable both ways: by replaying all notifications from the start, and from `getAllDatas` at any moment. If the two paths can disagree, one of them is wrong.
- Rebuild the current board from `getAllDatas`, never from history handlers. Use `preserve` only for fields the historical log needs.
- Do not keep critical state only in client memory: it is lost on refresh.
- Notifications may be sent from action methods, `onEnteringState`, or `setupNewGame` after players are initialised. They must not be sent from constructors or read-only methods such as a state's `getArgs`.
- Notifications are queued during an action and delivered when it completes, state transitions included. An exception rolls back the move and its queued notifications.
- An action that sends only private notifications gets no move ID. If it needs one, add a public notification, even with an empty message. Private and public notifications are stored separately, and private entries come before public ones in the restored log, so do not depend on their interleaving.
- Private data: put it under `_private` in a public notification, keyed by player. Do not send it to everyone and "ignore" it client-side; the data still reaches every browser. Spectators and replay viewers receive only public notifications.
- A notification with an empty message updates the interface without a log entry.
- Reserved notification names (never use for your own notifications):
  `gameStateChange`, `gameStateChangePrivateArg`, `gameStateMultipleActiveUpdate`, `newActivePlayer`, `playerstatus`, `yourturnack`, `clockalert`, `tableInfosChanged`, `playerEliminated`, `tableDecision`, `archivewaitingdelay`, `end_archivewaitingdelay`, `replaywaitingdelay`, `end_replaywaitingdelay`, `replayinitialwaitingdelay`, `end_replayinitialwaitingdelay`, `aiPlayerWaitingDelay`, `replay_has_ended`, `updateSpectatorList`, `wouldlikethink`, `updateReflexionTime`, `undoRestorePoint`, `resetInterfaceWithAllDatas`, `zombieModeFail`, `zombieModeFailWarning`, `aiError`, `skipTurnOfPlayer`, `zombieBack`, `allPlayersAreZombie`, `gameResultNeutralized`, `playerConcedeGame`, `showTutorial`, `showCursor`, `showCursorClick`, `skipTurnOfPlayerWarning`, `banFromTable`, `resultsAvailable`, `switchToTurnbased`, `newPrivateState`, `infomsg`.
- Predefined names you may use: `message` (log entry only), `simplePause` (delays following notifications; needs a `time` argument in ms), `tableWindow` (scoring dialog).

## 18. Notification timing in replays

- `this.bga.notifications.setupPromiseNotifications()` subscribes every `notif_...` method. Defaults: `prefix: 'notif_'`, `minDuration: 500`, `minDurationNoText: 1`, `logger: null`, `ignoreNotifications: []`, `onStart` and `onEnd` undefined; `handlers` can list extra objects holding handlers. Notifications registered this way are synchronous, with a minimum duration (500 ms with log text, 1 ms without) applied only when animations are active.
- A handler that returns a Promise ends when both the Promise and the minimum duration are done.
- If the same `notif_x` exists in several registered handler objects, all of them are called.
- Manual style *(older but documented)*: `dojo.subscribe('name', handler)` then `this.bga.gameui.notifqueue.setSynchronous('name', ms)`.
- Dynamic duration: `setSynchronous('name')` with no duration, then `setSynchronousDuration(ms)` inside the handler. If the handler never calls it, the game stays paused forever. Make sure every path calls it, including the fast-replay path.
- Do not combine a duration-less `setSynchronous` with `setIgnoreNotificationCheck` on the same notification: when the notification is ignored the handler never runs, the duration is never set, and the interface locks. Workaround: give `setSynchronous` a large dummy duration such as 5000 and reset it inside the handler.

## 19. Preview videos

*(wiki)*

- BGA periodically picks example games and generates the preview video shown on the game page from a selected replay (the one linked from the preview on the game page).
- The replay is opened with `&autoplay&target=video` and recorded at 1280 x 800 for 30 seconds, starting after 10 seconds.
- Hide modal popups and similar UI when `new URLSearchParams(window.location.search).get('target') === 'video'`.

## 20. Tutorials depend on replays

*(wiki)* A tutorial is an annotated replay (possible once the game is in beta). For tutorials to be buildable:

1. The replay archive must be valid: the "Replay game" function on a finished table runs start to finish without errors.
2. Each action in the replay must be reproducible by performing it manually in the same sequence as the original game.
3. Every interface element must be available for attaching a comment or highlight.

Usual causes of failure:

- For 1 and 2: a programmatic `bgaPerformAction` / `ajaxcall` in a notification handler or callback.
- For 2: the same game action can be triggered through different URLs or arguments depending on the UI path. One game action must always produce the same call with the same arguments, whichever way the player got there.
- For 3: overlapping elements hiding the `div` of an important element, or important elements without an `id`.

Version compatibility: a tutorial stays bound to the game version of its replay. A developer can repoint it to a newer version (Game Metadata Manager, **Tutorials**), which only works if the new version still accepts the old version's move notifications. Expecting a new parameter in an existing notification breaks it. After changing the version, test the tutorial; saving an empty value reverts it.

Tutorial publication thresholds: average rating 4.2 or higher; at least 10 ratings to move to beta; at least 100 ratings to go live. Otherwise an admin's help is needed.

## 21. Replay checklist

1. [ ] No UI change depends on the action call's callback or promise.
2. [ ] No programmatic `bgaPerformAction`.
3. [ ] Each `notif_` handler ends in the same display a refresh would give.
4. [ ] Custom animations respect `instantaneousMode` / `bgaAnimationsActive()`; Promises resolve immediately when animations are off.
5. [ ] Every dynamic-duration synchronous notification always sets its duration.
6. [ ] No blocking popups; optional dialogs guarded with `g_archive_mode`; modals hidden for `target=video`.
7. [ ] In-game "replay from this move" tested by clicking log entries.
8. [ ] Full replay of a finished game ("Replay game" on the table page) runs start to end without errors, including final scoring.
9. [ ] Important elements have ids and are not covered by other elements.
10. [ ] One action, one call signature, regardless of UI path.

---

## 22. Unclear / verify

- **`__()` in JavaScript.** A search of every local official and wiki doc copy finds no `__()` function. Only `_()` is documented for game code. If an older reference or another page mentions `__()`, verify it against the official front-end docs before using it.
- **`totranslate()`.** Only the wiki describes it, for options and statistics declared in PHP. The official docs describe JSON-based options, preferences and statistics whose names are marked automatically, and do not mention `totranslate()`. Treat it as legacy.
- **Wiki typo.** The wiki's "correct" example is written `clienttranslate_(...)`; the function is `clienttranslate(...)`.
- **`setIgnoreNotificationCheck` wording.** The official page says the predicate returns true when a notification should be ignored, then says "if it returns true, the notification will be dispatched". The second sentence appears to be an error; the example and the rest of the page mean true = ignored.
- **Mode globals are listed as deprecated.** The official gameui page documents `g_replayFrom`, `g_archive_mode` and `g_tutorialwritten` under a "Deprecated globals" heading, yet other official pages still use them in examples and no replacement is named. `instantaneousMode` and `bgaAnimationsActive()` are not marked deprecated; prefer those where they are enough.
- **Replay "minimum speed".** The guidelines require animations in replays to "play at a minimum speed" and be skippable, with no number given.
- **When the replay archive snapshot is taken.** The wiki says static files are archived "at the time of the game start". How this interacts with a deployment in the middle of a long turn-based game is not described.
- **Where Dummy translations sits.** The official page lists it among debug toolbar controls and notes some controls are hidden until enabled in the toolbar's settings menu; it does not say which. The `&dummyTranslations` URL parameter comes only from the wiki.
- **Context comments for translators.** The wiki says the developer can leave an English-to-English comment in the translation tool; the exact procedure is not described.
- **Plural forms.** No real plural system is documented; `(s)` is a convention, and languages with several plural forms get a single string.

## 23. Sources

Official (current):

- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/ (Translations; Managing errors and exceptions)
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/notify/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/debug/ (Dummy translations)
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-database-model/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-statistics/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/table-options/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/user-preferences/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/ (Translations, `bga_format`)
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/notifications/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/actions/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/gameui/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-art/
- https://doc.studio.boardgamearena.com/framework-documentation/guidelines/ (C.1, F.1, F.2)
- https://doc.studio.boardgamearena.com/get-started/start-real-project/

Community wiki (older, may be outdated):

- https://en.doc.boardgamearena.com/Translations
- https://en.doc.boardgamearena.com/Game_replay
- https://en.doc.boardgamearena.com/Tutorials_checklist
- https://en.doc.boardgamearena.com/Pre-release_checklist
- https://en.doc.boardgamearena.com/Post-release_phase
- Further reading named by the wiki: https://bga-devs.github.io/blog/posts/translations-summary/
