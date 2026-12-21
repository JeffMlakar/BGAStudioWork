# BGA Studio back-end configuration reference

Covers the declarative/config side of a BGA game: `gameinfos.jsonc`, `stats.jsonc`, `gameoptions.json(c)`, `gamepreferences.json`, zombie mode, and `dbmodel.sql`. Server-side components (Deck, ItemManager, counters, PHPUnit) are in [backend-libs.md](backend-libs.md).

Conventions used here:

- **Official** = current docs at doc.studio.boardgamearena.com. **Legacy** = older wiki / old projects; shown only so old code is recognisable.
- "Unclear / verify" notes mark places where the docs are silent or contradict themselves. Nothing in those notes should be coded against without checking a freshly generated project.

## Table of contents

1. [Config files at a glance](#1-config-files-at-a-glance)
2. [Game meta-information: gameinfos.jsonc](#2-game-meta-information-gameinfosjsonc)
3. [Game Metadata Manager (not in files)](#3-game-metadata-manager-not-in-files)
4. [Statistics: stats.jsonc](#4-statistics-statsjsonc)
5. [Table options: gameoptions.json](#5-table-options-gameoptionsjson)
6. [User preferences: gamepreferences.json](#6-user-preferences-gamepreferencesjson)
7. [Zombie mode](#7-zombie-mode)
8. [Bots / automa players (community notes)](#8-bots--automa-players-community-notes)
9. [Database model: dbmodel.sql](#9-database-model-dbmodelsql)
10. [Changing things on a released game](#10-changing-things-on-a-released-game)
11. [Unclear / verify (collected)](#11-unclear--verify-collected)
12. [Sources](#12-sources)

---

## 1. Config files at a glance

| File (project root) | Purpose | "Reload" button on the Studio *Manage game* page | Legacy equivalent |
|---|---|---|---|
| `gameinfos.jsonc` | Player counts, colors, ranking/Elo behaviour, flags | *Reload game informations* | `gameinfos.inc.php` (`$gameinfos` array) |
| `stats.jsonc` | Table and player statistics declarations | *Reload statistics configuration* | `stats.inc.php` (`$stats_type` array) |
| `gameoptions.json` (also referred to as `gameoptions.jsonc`) | Table options / variants chosen by the table creator | *Reload game options configuration* | `gameoptions.inc.php` |
| `gamepreferences.json` | Per-user interface preferences | *Reload game options configuration* (same button) | `gameoptions.inc.php` (`$game_preferences`) |
| `dbmodel.sql` | SQL creating custom tables; optional | n/a (run when a new table is created) | same |

Common behaviour for the four JSON files:

- Studio re-reads the file each time it is modified. If a change does not show up, the JSON almost certainly has a syntax (or semantic) error.
- Pressing the matching reload button shows either the parsed JSON or an error message saying what to fix (for example a duplicated statistic id).
- All `name` / label strings in stats, options and preferences are picked up by the translation system automatically; write them in English, no `clienttranslate` wrapper is involved in JSON.

---

## 2. Game meta-information: gameinfos.jsonc

The generated file is commented and most fields are self-describing. The official page only documents the fields that need care; those are all listed below. Every other field: follow the comment in the generated `gameinfos.jsonc`.

### 2.1 Fields documented by the official docs

| Field | Type / allowed values | Default | Meaning and gotchas |
|---|---|---|---|
| `players` | array of ints, e.g. `[2]`, `[3,4,5,6]` | generated | Supported player counts. Close running tables (Express Stop) before narrowing it. |
| publisher fields | publisher name, publisher URL, publisher BGG id | - | Must match the real publisher. Special BGG ids: **171** = public domain, **4** = self-published, **772** = prototype / looking for a publisher. For those three the publisher URL may be empty. (Exact key names: see Unclear note below.) |
| time profile fields | numbers | generated | Leave the defaults. From beta onward an automatic process tunes them to real game durations and the file values are then ignored; later changes need an admin. |
| `suggest_player_number` | single int or `null` | `null` | Recommended player count. Use `null` unless one count is clearly best (BGG polls help). Side effects: (a) Elo K-factor is multiplied by the player count but **capped at this number** when set (6-player game with suggestion 3 uses the 3-player multiplier); with `null` there is no cap. (b) With `null`, the automatic lobby tries the **lowest** supported count first; if that count is not compatible with the default options (e.g. a solo mode that needs training mode) you must set a suggestion that is. |
| `not_recommend_player_number` | array of ints or `null` | `null` | Player counts that give a clearly worse experience, e.g. `[6]`. |
| `player_colors` | array of hex strings **without `#`**, e.g. `["ff0000","008000"]` | generated | Default colors. May list more colors than max players, but the game must support every listed color. Actual assignment happens in PHP `setupNewGame`. |
| `favorite_colors_support` | bool | - | Advertises that players' preferred colors may be honoured. The flag alone does nothing: `setupNewGame` must call `reattributeColorsBasedOnPreferences($players, $gameinfos['player_colors'])` (read config with `$this->getGameinfos()`). Use only when colors do not affect rules. |
| `losers_not_ranked` | bool | `false` | When `true`, results show "Winner" for first place and "Loser" for everyone else. Give all winners the same score and all losers score `0`. Do **not** use for 2-player games, cooperative games, or games with frequent perfect ties (Elo does not move when everyone has identical score and tie-breaker). |
| `disable_player_order_swap_on_rematch` | bool | `false` | By default a rematch rotates player order so the first player changes. `true` turns rotation off (use when the game randomises order itself). |
| `tie_breaker_description` | string, **single line** | - | Explains how the auxiliary score (`playerScoreAux`) is computed; shown in the results tooltip. The text is injected into generated JavaScript, so a newline can break game loading. |
| `tie_breaker_split` | array of ints, e.g. `[10000, 100, 1]` | - | For multi-level tie breakers packed into one aux score. See 2.2. |
| `is_coop` | `1` for full cooperation | - | Cooperative game. Default convention: shared positive score = win, zero or below = loss. |
| `coop_elo_mode` | object, see 2.3 | absent | Optional Elo reference table for cooperative games. Generally discouraged. |
| `language_dependency` | `false` / omitted, `true`, or map `{"1": "en", "2": "fr"}` | omitted | `false`/omitted: no restriction. `true`: players must share a common language, no fixed list. Map: restricts to the listed languages and assigns each an index; read the chosen index with `tableOptions->getGameLanguage()` (PHP and JS). The index is game config, not the viewer's UI language. |
| `db_undo_support` | bool | - | Enables DB savepoints for `undoSavepoint` / `undoRestorePoint`. Adding it to a released game only affects newly created tables; running tables may lack the savepoint tables. |
| minimum screen size settings | - | - | Control mobile / small-desktop layout. Documented only on the wiki page "Your game mobile version" (not covered here). |

Team-game Elo ("Teammate: -100%" so teammates do not gain/lose Elo against each other, as in Tichu/Spades/Belote) is **not a file setting**: ask a BGA admin. It must not be applied to cooperative games or to games with three or more competing sides (free-for-all with 3+ players, 2v2v2, ...).

### 2.2 Multiple tie breakers

Pack the tie breakers into the single aux score with multipliers and declare the same multipliers in `tie_breaker_split`.

```php
// e.g. in the end-score state: money first, then buildings, then cards
$aux = 10000 * $money + 100 * $buildings + $cardsInHand;
$this->bga->playerScoreAux->set($playerId, $aux, null);
```

```jsonc
"tie_breaker_description": "Remaining money, then buildings built, then cards in hand",
"tie_breaker_split": [10000, 100, 1]
```

The results screen then reveals only as many components as are needed to break the tie (money; money + buildings; all three). Each lower component must stay strictly below the ratio between neighbouring multipliers (here buildings < 100 and cards < 100), otherwise components bleed into each other.

### 2.3 Cooperative Elo (`coop_elo_mode`)

Default cooperative rating: players gain as many rating points as their score; positive = win, `<= 0` = loss. For games whose difficulty hardly varies, one fixed score for every setting is fine; otherwise scale the final score with difficulty.

`coop_elo_mode` replaces that with reference Elo values (the wiki describes a 1300 to 2500 scale); players who keep winning at a given difficulty converge to its reference value. Officially "generally not recommended": it tempts players to abandon losing games or avoid newcomers.

Shape:

```jsonc
"coop_elo_mode": {
  "type": "points_references",
  "references": [
    // one entry per (player count [, option combination])
    { "players_nbr": 2, "options": { "100": 1, "101": 0 }, "elo": { "0": 1000, "1": 1400 } },
    { "players_nbr": 2, "options": { "100": 2, "101": 0 }, "elo": { "0": 1000, "1": 1540 } },
    { "players_nbr": 3, "options": { "100": 1, "101": 0 }, "elo": { "0": 1000, "1": 1350 } }
  ]
}
```

| Key | Meaning |
|---|---|
| `type` | Only documented value: `"points_references"`. |
| `references[].players_nbr` | Player count this row applies to. |
| `references[].options` | Optional. Map of table option id to option value that must match. Omit it to key the row on player count only. |
| `references[].elo` | Map of **final score** to reference Elo. Win/loss games use `"0"` and `"1"`; score-graded games use one key per achievable score (e.g. `"0"` .. `"12"`). |

All object keys (option ids, scores) must be quoted strings. Every combination of player count and option values that can occur needs its own row (the official example enumerates 5 difficulty levels x 2 values of option 101 x 2..4 players = 30 rows).

### 2.4 Legacy

- Old projects have `gameinfos.inc.php` containing a PHP `$gameinfos = [...]` array with the same key names. Descriptive fields that used to live there (designer, artist, year, complexity, description, tags, ...) have moved to the Game Metadata Manager (section 3).

> **Unclear / verify.** The official page does not spell out the exact key names of the publisher fields, the time-profile fields, or the screen-size fields, and does not give an exhaustive field list. Legacy `gameinfos.inc.php` files use names such as `publisher`, `publisher_website`, `publisher_bgg_id`, `bgg_id`, `fast_additional_time`, `medium_additional_time`, `slow_additional_time`, `game_interface_width`, `is_beta`; these come from prior knowledge of old projects, not from the docs read for this reference. Treat the generated `gameinfos.jsonc` of a new Studio project as the authority on key names and on which keys still exist.
>
> Partly confirmed against `_ide_helper.php`: the documented return shape of `Table::getGameinfos()` lists the keys `game_name`, `publisher`, `publisher_website`, `publisher_bgg_id`, `bgg_id`, `players`, `suggest_player_number`, `not_recommend_player_number`, `estimated_duration`, `fast_additional_time`, `medium_additional_time`, `slow_additional_time`, `tie_breaker_description`, `losers_not_raned` (sic, presumably `losers_not_ranked`), `solo_mode_ranked`, `is_coop`, `language_dependency`, `player_colors`, `favorite_colors_support`, `disable_player_order_swap_on_rematch`, and `game_interface_width` (`{ min: int, autoscale?: bool|'viewport' }`). So the publisher, time-profile and screen-size key names above are real. Two caveats: the stub types `suggest_player_number` as `?array<int>` (the docs page describes a single int) and `language_dependency` as `bool` (the docs also allow a map); and `is_beta`, `tie_breaker_split`, `coop_elo_mode`, `db_undo_support` are not in that list.

---

## 3. Game Metadata Manager (not in files)

Descriptive information is edited in the web-based Game Metadata Manager, not in the repository. Important: **there is no Studio version of the manager**; a game must be deployed to at least alpha before these screens are reachable, so none of this can be tested in Studio.

| Item | Rules |
|---|---|
| Artist(s), Designer(s) | Comma-separated lists. *Auto-fill* can pull these from BGG (fills only empty fields). |
| Publication year | First publication year; negative for BC. Auto-fillable. |
| Minimum age | As on the box ("10+" becomes 10). Auto-fillable. |
| Complexity, Luck, Strategy, Diplomacy | Each 0 to 5 (0 = none/extremely simple, 5 = extreme). |
| Description | Array of plain-text paragraphs, no HTML; aim for 100 to 150 words total. |
| Zombie Mode level | 0 to 3, see section 7. Pick the most common level in your implementation; on a tie pick the lowest. |
| Game page warning | Only with admin approval. |
| Custom "buy this game" button | URL + site name; default is an Amazon search for the game name. |
| Major Variants images | One image per value of the `major` table option (default: box image). |
| Media, tags | Separate manager pages (not covered in this file). |

---

## 4. Statistics: stats.jsonc

### 4.1 File format

Two sections plus an optional label map:

```jsonc
{
  "table": {
    "roundsPlayed":  { "id": 10, "name": "Rounds played", "type": "int" },
    "winningFaction": { "id": 11, "name": "Winning faction", "type": "int" }
  },
  "player": {
    "cardsPlayed":   { "id": 10, "name": "Cards played", "type": "int" },
    "faction":       { "id": 11, "name": "Faction", "type": "int" },
    "avgPointsPerRound": { "id": 12, "name": "Average points per round", "type": "float" },
    "debugCounter":  { "id": 13, "name": "Internal counter", "type": "int", "display": "limited" }
  },
  "value_labels": {
    "11": ["None (or tied)", "Red clan", "Blue clan", "Green clan"]
  }
}
```

| Element | Rules |
|---|---|
| `table` | Statistics with one value per game. |
| `player` | Statistics with one value per player per game. |
| key (e.g. `cardsPlayed`) | The name used from PHP. |
| `id` | Integer **>= 10** (lower ids are reserved). This is what the BGA site stores history under: changing an id loses all historical data for the stat; never reuse the id of a deleted stat. A duplicate id is reported as an error by the reload button. The official example uses the same id (10) once in `table` and once in `player`, so ids are scoped per section. |
| `name` | Display label; auto-translated. |
| `type` | `"int"`, `"float"` or `"bool"`. |
| `display` | Optional. `"limited"` restricts visibility to developers, publishers and admins. |
| `value_labels` | Optional top-level map: stat id (as string) to an array of labels; the stat's integer value indexes the array (value 0 = first label). Applies to **both** the table and the player stat with that id, so only share an id between sections when the labels make sense for both (e.g. "winning faction" and "player's faction"); otherwise use distinct ids. |

### 4.2 Using statistics from PHP

Accessors: `$this->bga->tableStats` and `$this->bga->playerStats`.

| Call | Signature | Notes |
|---|---|---|
| `tableStats->init` | `init(string\|array $nameOrNames, int\|float\|bool $value): void` | In `setupNewGame`. Array form sets several names to the same value. |
| `tableStats->get` | `get(string $name): int\|float\|bool` | Typed per declaration. |
| `tableStats->set` | `set(string $name, int\|float\|bool $value): void` | |
| `tableStats->inc` | `inc(string $name, int\|float $delta): void` | Signed delta. Not allowed on `bool`. |
| `playerStats->init` | `init(string\|array $nameOrNames, int\|float\|bool $value, bool $updateTableStat = false): void` | Initialises for **all** players; call in `setupNewGame` after the player table is populated. `updateTableStat: true` also initialises the same-named table stat. |
| `playerStats->get` | `get(string $name, int $playerIdOrNo): int\|float\|bool` | |
| `playerStats->getAll` | `getAll(string $name): array` | Keyed by player id, or by player number in `useNo` mode. |
| `playerStats->set` | `set(string $name, int\|float\|bool $value, int $playerIdOrNo): void` | Does not touch a same-named table stat. |
| `playerStats->setAll` | `setAll(string $name, int\|float\|bool $value): void` | Does not touch a same-named table stat. |
| `playerStats->inc` | `inc(string $name, int\|float $delta, int $playerIdOrNo, bool $updateTableStat = false): void` | `updateTableStat: true` adds the same delta to the same-named table stat. Not allowed on `bool`. |
| `playerStats->incAll` | `incAll(string $name, int\|float $delta): void` | Does not touch a same-named table stat. |
| `playerStats->setUseNo` | `setUseNo(bool $useNo): void` | `true`: all player arguments and `getAll` keys are player numbers. Default is player ids. Set once in the Game constructor after `parent::__construct()`. |

```php
// Game constructor
$this->bga->playerStats->setUseNo(true);

// setupNewGame, after players exist
$this->bga->tableStats->init(['roundsPlayed'], 0);
$this->bga->playerStats->init('cardsPlayed', 0);
if ($this->bga->tableOptions->get(100) === 2) {          // only for the variant that uses it
    $this->bga->playerStats->init('expansionCardsPlayed', 0);
}

// in an action
$this->bga->playerStats->inc('cardsPlayed', 1, $playerNo);

// in the end-score state (the state just before game end)
foreach ($this->bga->playerStats->getAll('pointsFromRounds') as $playerNo => $points) {
    $rounds = max(1, $this->bga->tableStats->get('roundsPlayed'));
    $this->bga->playerStats->set('avgPointsPerRound', $points / $rounds, $playerNo);
}
```

Rules and gotchas:

- **Initialise only what applies.** A stat that is never initialised or updated shows as "-" and is excluded from averages/cumulative stats. Initialising to 0 and never touching it records a real 0 that drags averages down. So variant-specific stats must be initialised only when the variant is on.
- Derived/average stats: compute them in a dedicated end-score state placed immediately before the framework's end-game state (the end-game state itself cannot be modified).
- A player leaving (zombie) means the game no longer counts toward statistics.
- Good stat candidates: points per scoring category, counts per action type, resources gained/spent/left, efficiency ratios, interaction counts, game length / end reason, chosen faction or role (with `value_labels`).

### 4.3 Legacy

- File `stats.inc.php` defining a `$stats_type` PHP array with the same `table` / `player` structure.
- Methods on the game class: `initStat`, `setStat`, `incStat`, `getStat` (plus the undocumented, side-effect-prone `setStatForAllPlayers`). The modern accessors replace them, and **the argument order changed**: modern `set`/`inc` take the *name first*, then value/delta, then player. Do not port legacy calls by just renaming.

> **Unclear / verify.**
> - The official stats page example for the average reads `playerStats->get('avgTrickWonPerRound', ...)` and then divides it, i.e. it reads the stat it is about to overwrite; almost certainly the base stat (`trickWon`) was intended.
> - The "limited" example in the docs shows the stat object outside a `table`/`player` wrapper; it is assumed to belong inside one of them like any other stat.
> - Whether `value_labels` may be a map (non-contiguous values) instead of a list is not stated; the only documented form is a 0-based list.

---

## 5. Table options: gameoptions.json

Options are chosen by the table creator and usually map to variants/expansions.

> **Unclear / verify (file name).** The table-options page calls the file `gameoptions.json`; the PHP `tableOptions` page calls it `gameoptions.jsonc`; and the official example contains a trailing comma, which is only legal in JSONC. Use whichever name the generated project contains, and avoid trailing commas to be safe.

### 5.1 Structure

Top level is a map from option id to option definition.

```jsonc
{
  "100": {
    "name": "Expansion",
    "level": "major",
    "values": {
      "1": { "name": "Base game" },
      "2": { "name": "Bigger is Better", "tmdisplay": "Bigger is Better", "nobeginner": true, "beta": true }
    },
    "default": 1
  },
  "101": {
    "name": "Draft",
    "values": {
      "0": { "name": "Off" },
      "1": { "name": "On", "tmdisplay": "Draft", "description": "Players draft their starting hands.", "premium": true }
    },
    "default": 0,
    "displaycondition": [
      { "type": "otheroption", "id": 100, "value": [2] }
    ],
    "notdisplayedmessage": "Draft is only available with the expansion.",
    "startcondition": {
      "0": [],
      "1": [
        { "type": "maxplayers", "value": 3, "message": "Draft supports at most 3 players." }
      ]
    }
  }
}
```

### 5.2 Option-level properties

| Property | Required | Meaning |
|---|---|---|
| key (option id) | yes | Integer in **100 to 199**; need not be consecutive. Used to read the option. Never change an id once in production; never reuse the id of a removed option. Independent from preference ids (preference 100 and option 100 are unrelated). |
| `name` | yes | Label beside the control. Auto-translated. |
| `values` | yes | Map of value id to value definition (5.3). |
| `default` | yes | Default value id. Should be the base game; players do not expect expansions on by default. Required even when the option renders as a checkbox. |
| `level` | no | `"base"` (default, can be omitted), `"major"`, or `"additional"`. See 5.4. |
| `displaycondition` | no | Array of conditions; decides whether the option is **shown** at all. |
| `displayconditionoperand` | no | `"and"` (default: all display conditions must hold) or `"or"` (at least one). |
| `notdisplayedmessage` | no | Text shown in place of the control when `displaycondition` hides the option. |
| `startcondition` | no | Map of value id to an array of conditions checked when the table is started. All conditions of the **selected value** must hold, otherwise a red error is shown and the game does not start. |

### 5.3 Value-level properties

| Property | Meaning |
|---|---|
| key (value id) | Integer returned by the API. Use `0` and `1` for booleans. |
| `name` | Label shown to the table creator. Auto-translated. |
| `description` | Optional longer text shown under the option while this value is selected. |
| `tmdisplay` | Text shown in the table summary in the lobby. For on/off variants: the variant name for "on", empty/omitted for "off". |
| `nobeginner` | `true`: not recommended for beginners (expansion, rule-changing variant). |
| `firstgameonly` | `true`: recommended only for a first, introductory game. |
| `beta` | `true`: value is in beta; players get a warning at start. |
| `alpha` | `true`: value is in alpha; warning, and the game can only be started in training mode. |
| `premium` | `true`: only Premium members can select it. |

### 5.4 Levels

| Level | Effect |
|---|---|
| `base` | Normal option. |
| `major` | Shown at the top with a dedicated carousel UI. **At most one** per game, and it must change gameplay significantly. May have more than two values. Per-value images are set in the Metadata Manager ("Major Variants"; alpha stage or later, not testable in Studio). Name values descriptively: option "Expansion" with values "Base game" / "Bigger is Better", not option "Bigger is Better" with "Enabled" / "Disabled". |
| `additional` | Hidden by default behind an expander; use for minor details to keep the panel short. |

### 5.5 Conditions

Condition object: `{ "type": ..., ... }`.

| `type` | Fields | In `displaycondition` | In `startcondition` |
|---|---|---|---|
| `minplayers` | `value`: int | yes. `value` may also be an **array of allowed player counts** (for non-consecutive sets) | yes, single int only (arrays not supported) |
| `maxplayers` | `value`: int | yes | yes |
| `otheroption` | `id`: option id, `value`: int or array of ints | yes: other option must be one of the values | yes |
| `otheroptionisnot` | `id`, `value`: int or array | yes: other option must be none of the values | yes |

Start conditions additionally carry `"message"`: the error text shown when the condition fails.

Which to use:

- `displaycondition` works on the **whole option**: hide it when it makes no sense (e.g. show only the map option matching the player count).
- `startcondition` works on the **selected value**: keep the option visible but forbid certain combinations (e.g. two "faction" options that must not have the same value).

Typical solo/multiplayer split:

```jsonc
"102": {
  "name": "Solo difficulty",
  "values": { "0": { "name": "Apprentice", "tmdisplay": "Apprentice" },
              "1": { "name": "Master", "tmdisplay": "Master" } },
  "default": 0,
  "displaycondition": [ { "type": "maxplayers", "value": 1 } ]
},
"103": {
  "name": "Board setup",
  "values": { "1": { "name": "Mirror setup" }, "2": { "name": "Random setup" } },
  "default": 1,
  "displaycondition": [ { "type": "minplayers", "value": [2, 3, 4] } ]
}
```

### 5.6 Presentation

An option renders as a **checkbox** instead of a dropdown when it has exactly two values whose names are (case-insensitive) one of the pairs yes/no, on/off, enabled/disabled. This affects display only; `default` is still mandatory and may be either state.

### 5.7 Reading options

PHP, `$this->bga->tableOptions`:

| Method | Signature | Notes |
|---|---|---|
| `get` | `get(int $optionId): ?int` | Id 100 to 199. Returns `null` when the table has no such option, e.g. a table created before the option was added: always supply a fallback (`?? 1`). |
| `set` | `set(int $optionId, int $value): void` | For "random" options: resolve the random pick in game logic, then store the concrete value so the displayed option matches. Throws if the id or the value is not in the config. |
| `isTurnBased` | `isTurnBased(): bool` | |
| `isRealTime` | `isRealTime(): bool` | |
| `getGameVersion` | `getGameVersion(): int` | Version of the game code this table runs. |
| `getGameLanguage` | `getGameLanguage(): ?int` | Index from `language_dependency`; `null` if the game has no game languages. |

JavaScript, `this.bga.tableOptions`:

| Method | Notes |
|---|---|
| `get(optionId: number): number` | Numeric value. The docs say it **throws** if the option does not exist (unlike PHP, which returns `null`); `bga-framework.d.ts` only declares the `number` return type. |
| `isTurnBased()`, `isRealTime()` | Booleans. |
| `getGameVersion()` | Version recorded when the page was loaded. |
| `getGameLanguage()` | Language index or `null`. |

```php
$draft = ($this->bga->tableOptions->get(101) ?? 0) === 1;
```

```js
if (this.bga.tableOptions.get(100) === 2) { /* show expansion board */ }
```

### 5.8 Legacy

- `gameoptions.inc.php` with `$game_options` PHP arrays (same property names).
- Reading options through game-state labels / numeric globals (`getGameStateValue` on a label bound to the option id in `initGameStateLabels`). Also reading framework globals directly: **200** (game speed / turn-based), **207** (language), **300** (game version). Replace those with `isTurnBased()`/`isRealTime()`, `getGameLanguage()`, `getGameVersion()`.

> **Unclear / verify.**
> - Ids are stated to be 100 to 199, yet the official example has a display condition referencing option id `201`. Ids from 200 up are framework-owned; do not define them.
> - One official example writes `values` as a JSON **array** of value objects rather than a map; the resulting value ids are not stated (presumably the 0-based index). Always use the explicit map form.
> - The docs list `displayconditionoperand` and `startcondition` inside the list of display-condition types; they are option-level properties as shown in 5.2.
> - Whether start conditions honour an and/or operand is not documented (documented behaviour: all must hold).

---

## 6. User preferences: gamepreferences.json

Per-player interface settings (accessibility, colorblind support, layout). They appear in the hamburger menu at the top of the game page next to the built-in "Display game logs" and "Display tooltips". They never affect the table as a whole. Keep the list short: add one only if it clearly helps a large share of players.

### 6.1 Format

```jsonc
{
  "100": {
    "name": "Colorblind support",
    "needReload": false,
    "values": {
      "0": { "name": "None" },
      "1": { "name": "Numbers" },
      "2": { "name": "Shapes" }
    },
    "default": 0
  }
}
```

| Property | Meaning |
|---|---|
| key (preference id) | Integer **100 to 199**, not necessarily consecutive. Never change once in production; never reuse a removed id. Separate namespace from table option ids. |
| `name` | Label next to the dropdown. Auto-translated. |
| `values` | Map of value id to `{ "name": ... }` (label, auto-translated). Use 0/1 for booleans. |
| `default` | Default value id; choose what suits most players, since newcomers rarely open the menu. |
| `needReload` | `true`: the whole game interface reloads automatically when the preference changes. Default `false`. Prefer reacting in JS without reloading. |

### 6.2 Reading and reacting

JavaScript, `this.bga.userPreferences`:

| Member | Use |
|---|---|
| `get(prefId: number): number` | Current value (what the menu's select shows). |
| `set(prefId: number, value: number): void` | Change it programmatically; same effect as the player changing the select. |
| `onChange?: (prefId: number, value: number) => void` | Assignable callback, called when a preference changes. Assign in the Game constructor. |
| `toggleVisibility(prefId: number, visible?: boolean): void` | Hide/show a preference entry (e.g. hide a sub-setting when its parent is off). |

(Signatures confirmed against `bga-framework.d.ts`: ids and values are typed `number`.)

```js
// Game constructor
this.bga.userPreferences.onChange = (prefId, value) => this.onPrefChanged(prefId, value);

onPrefChanged(prefId, value) {
  switch (prefId) {
    case 100:
      document.documentElement.dataset.colorblind = String(value);
      break;
    case 101: // "confirm moves": hide the dependent "confirm timer" pref when off
      this.bga.userPreferences.toggleVisibility(102, value != 0);
      break;
  }
}
```

PHP, `$this->bga->userPreferences`:

| Method | Signature | Notes |
|---|---|---|
| `get` | `get(int $playerId, int $prefId): ?int` | Takes a player **id** (not number). Returns the server's cached value or `null` if unset, so always add a fallback: `->get($playerId, 100) ?? 0`. The cache is refreshed when a player changes a preference or opens a running turn-based table. Changing preferences is done from the front end. |

### 6.3 Legacy

- Preferences declared as `$game_preferences` in `gameoptions.inc.php`; JS read through `this.prefs[id].value` and DOM listeners on the preference selects. Replace with `this.bga.userPreferences`.

> **Unclear / verify.**
> - The front-end docs' examples use preference ids 201 and 101/102 although the config page limits ids to 100 to 199; stick to 100 to 199.
> - Whether `onChange` fires once per preference at page load (so initial state can be applied from it) is not stated. Apply the initial state explicitly in `setup` with `get()`.

---

## 7. Zombie mode

### 7.1 What it is

A player who quits, or is expelled for running out of time, becomes a **zombie**. The game stops counting for statistics, but the remaining players must still be able to finish. The framework therefore calls your code to play on behalf of the zombie whenever that player has to act. The zombie exists to let the game continue: never use it to end the game early, not even in a 2-player game.

### 7.2 Levels

| Level | Name | Behaviour |
|---|---|---|
| 0 | Passing | Skip to the next step without acting, except for the minimum needed to keep the game consistent (e.g. in a drafting game discard a random card so hand sizes stay right; roll the dice then pass). |
| 1 | Random | Take a random **legal** action. |
| 2 | Greedy | Take the action with the best immediate gain from currently visible information. No planning, no memory of revealed information, no blocking. Break ties by cheapest, then randomly. |
| 3 | Smart | Plans ahead and/or remembers revealed information. |

Target level 1 or 2. Level 0 is acceptable only for games that are solo-only. Declare the level in the Game Metadata Manager (most common level across states; lowest on a tie). Design heuristic: the rules do not cover this, so imagine a friend had to leave the table and you want to finish in the spirit of the game; no full AI is needed.

### 7.3 Required implementation (modern, state classes)

Every state class except `GAME`-type states **must** define a `zombie` method. The framework calls it when the player leaves and each later time that player must act.

| Aspect | Rule |
|---|---|
| First parameter | Name decides what you get: `int $playerId` receives the player **id**; `int $playerNo` (or `int $player_no`) receives the player **number**. |
| `array $args` | Optional "magic" parameter; receives the result of the state's `getArgs()`, so the zombie can pick from the same list of legal moves sent to the client. |
| Return value | Same contract as `onEnteringState`: typically the next state class, or simply the return value of one of the state's own `act...` methods. |
| Forbidden | `getCurrentPlayerId()` / `getCurrentPlayerName()`: the server is acting, there is no current player. Use the supplied parameter, or `$this->game->getPlayerNameByNo($playerNo)`. |
| Design consequence | Action methods must accept the acting player as a parameter (not derive it from the current player) so the zombie can call them. Rule validation should behave identically for humans and zombies; `isCurrentPlayerZombie()` should never be needed. |

```php
// Level 0: just move on
public function zombie(int $playerNo): string
{
    return NextPlayer::class;
}

// Level 1: random legal move, reusing the real action
public function zombie(int $playerNo, array $args)
{
    if (count($args['playableCardIds']) === 0) {
        return NextPlayer::class;
    }
    $cardId = $this->getRandomZombieChoice($args['playableCardIds']);
    return $this->actPlayCard((int)$cardId, $playerNo, $args);
}

// Level 2: score each option, take the best
public function zombie(int $playerNo, array $args)
{
    $points = [];
    foreach ($args['possibleSpaces'] as $space) {
        $points[$space] = $this->game->immediatePointsFor($playerNo, $space); // game-defined
    }
    $space = $this->getBestZombieChoice($points);
    return $this->actPlaceToken($space, $playerNo, $args);
}
```

Helpers called on the state object (`$this->`); they are public methods of `Bga\GameFramework\States\GameState` (signatures confirmed against `_ide_helper.php`):

| Helper | Behaviour |
|---|---|
| `getRandomZombieChoice(array $choices): mixed` | Zombie level 1: returns one random entry of the array. Tutorials pass arrays of ids, of `['x'=>..,'y'=>..]` arrays and of item objects and use the returned element directly. |
| `getBestZombieChoice(array $choices, bool $reversed = false): mixed` | Zombie level 2: `$choices` is a map `choiceKey => points`; returns the key with the most points, chosen **at random among tied top choices**. `$reversed = true`: the fewest points win instead. |

For multi-select decisions the tutorial simply shuffles the candidate ids and slices off the required number.

### 7.4 Testing

- Debug menu (Studio, top right): the arrow/play button runs **one iteration** of zombie logic for every currently active player. Other controls: run N iterations, run until the viewing player is active, run to the end of the game (your zombies must be able to finish a whole game).
- From PHP debug functions: `$this->bga->debug->playUntil(callable $fn)`. The callback receives the iteration count (starting at 0) and is checked before each iteration; zombie methods run for active players until it returns `true`.

```php
public function debug_play10(): void
{
    $this->bga->debug->playUntil(fn(int $count): bool => $count >= 10);
}
```

- Real quit test: create the table in **Friendly mode** (the infinite-time symbol when starting from the game page), Express Start, open the game as another player, choose *Quit this game* and confirm. Friendly mode avoids the karma penalty; in other modes repeated quitting can lower a test account's karma until it can no longer join games.
- Zombie methods double as a cheap automated playtest: save state, click the arrow repeatedly, reload state.

### 7.5 Related notes

- A player leaving normally **neutralises** the result (no ranking kept). Games that stay fair with a zombie can ask Studio Support for the "Keep ranking on player quit" setting.
- `getGameProgression()` is also used by the framework when handling a player leaving or conceding, so keep it meaningful.

### 7.6 Legacy

Old single-file games implement one method on the game class, `zombieTurn($state, $active_player)`, branching on the state type/name and calling `$this->gamestate->nextState('zombiePass')` (or `setPlayerNonMultiactive` for multi-active states), with a `zombiePass` transition declared in `states.inc.php`. The legacy `Table` class also exposes `checkZombieTurn`, `zombieBack` and `onPlayerHasBeenZombified` (framework hooks; the last one is rarely overridden and must call the parent). With state classes, use per-state `zombie()` instead.

> **Unclear / verify.**
> - Settled (confirmed against `_ide_helper.php`): `getRandomZombieChoice(array $choices): mixed` and `getBestZombieChoice(array $choices, bool $reversed = false): mixed`; the latter returns "a random top choice", so ties are broken randomly.
> - The legacy `zombieTurn` description comes from prior knowledge of old projects; the stub confirms only its signature (commented out): `zombieTurn(array $state, int $active_player): void`, with `$state` holding `type` and `name`.
> - The zombie-mode page says to name the parameter `int $playerNo`; the state-classes page says the default first parameter is `int $playerId`. Both work; the parameter **name** selects id vs number.

---

## 8. Bots / automa players (community notes)

Source: community wiki only; treat as patterns, not framework API.

- The framework has no general AI/bot support. "Bot" here means a programmed automa (solo/co-op opponent), implemented entirely by the game.
- The only production-viable approach is a **server-side bot executed inside game-state logic**: after (or instead of) a human's turn, a `GAME` state plays the automa's moves.
- You cannot insert fake rows into the framework `player` table and cannot make a fake player active or multi-active.
- Reserve non-existing player ids for bots (e.g. 1 to 6) and write all rule/action functions to take the acting player as a parameter (the same design zombie mode requires). Keep "AJAX action" entry points separate from the functional code so both humans and the bot can call it.
- If the bot needs name/color/order/score, keep them in your own table mirroring the player columns (`player_id`, `player_name`, `player_color`, `player_no`, `player_score`, `player_score_aux`, ...), and wrap helpers such as `getPlayerNameById` so they also resolve bot ids. A merged "players including bots" loader is a common helper; cache it.
- Notifications that use `${player_name}` for a bot should also carry the fake `player_id`, and `getAllDatas()` should include an entry for the fake id under `players` (`id`, `score`, `color`, `name`).
- Front end: `this.bga.playerPanels.addAutomataPlayerPanel(id: number, name: string, params: { color?: string; iconClass?: string; score?: number; }): void` adds a player panel for an automa (signature confirmed against `bga-framework.d.ts`; 0 or a negative id is recommended).
- `PlayerCounter::initDb` accepts arbitrary ids, and the official docs note that a game with an automaton may need to pass the automaton's id too (see backend-libs.md).
- A **testing bot** (Studio-only JS that clicks buttons for the player, toggled by a debug button) is a separate, test-only idea. A JS bot playing as a real connected user is not feasible and likely against BGA's terms.

---

## 9. Database model: dbmodel.sql

### 9.1 Rules

- `dbmodel.sql` sits at the project root and holds the `CREATE TABLE` statements for **your custom tables**. It is executed before each new game table is set up.
- It is optional. If everything is stored through ItemManager, PlayerCounter, TableCounter and globals, delete the file.
- Do **not** declare tables that ItemManager creates (`initDb()` builds them from the item class) or the counter tables.
- Keep the model small and simple; games have few pieces.
- Store only **dynamic** state. Static data (card definitions, board layout) belongs in PHP.
- Never store translatable text; store a code and map it to a translatable string in PHP.
- One Manager class per table; only that class issues SQL for the table.

### 9.2 Tables owned by the framework

| Table | Access through |
|---|---|
| `player` | player info helpers, `playerScore` / `playerScoreAux` counters |
| `global` | globals API (`$this->bga->globals`), table options |
| `stats` | `tableStats` / `playerStats` |
| `gamelog` | notifications |
| `bga_*` (e.g. `bga_player_counters`, `bga_table_counters`) | the corresponding components |

You must not change the schema of these tables and must not query them directly from game code; use the framework APIs. They can be inspected with the *Go to game database* button and the debug buttons for counters and globals.

Legacy contrast: old projects commonly put `ALTER TABLE player ADD ...` in `dbmodel.sql` to hang per-player resources on the player row and read/write `player_score` with raw SQL. Under the current rules use a PlayerCounter (or your own table) instead.

### 9.3 Minimal custom table example

```sql
-- dbmodel.sql
CREATE TABLE IF NOT EXISTS `board_cell` (
  `x` TINYINT UNSIGNED NOT NULL,
  `y` TINYINT UNSIGNED NOT NULL,
  `owner_no` TINYINT UNSIGNED NULL,
  PRIMARY KEY (`x`, `y`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

(The legacy Deck table schema is in backend-libs.md.)

### 9.4 Changing the schema of a game with tables in progress

Override `upgradeTableDb($fromVersion)` on the Game class. It runs for tables created with an older game version.

```php
public function upgradeTableDb($fromVersion)
{
    // $fromVersion: version the table was last running; compare with the
    // version number currently in production (format YYMMDDHHMM).
    if ($fromVersion <= 2609011200) {
        $this->applyDbUpgradeToAllDB(
            "ALTER TABLE `DBPREFIX_board_cell` ADD `locked` TINYINT UNSIGNED NOT NULL DEFAULT 0"
        );
    }
}
```

Rules:

1. Guard every change with the version check.
2. Send the SQL through `applyDbUpgradeToAllDB($sql)` and prefix every table name in it with `DBPREFIX_`. The framework then applies it to the live table **and** to its savepoint/replay copies, which must keep an identical schema or the game can get blocked.
3. Make the same change in `dbmodel.sql` so new tables get it.
4. For ItemManager tables, use `upgradeTableDbAddColumns([...])` for new `#[ItemField]` columns (backend-libs.md).
5. New PlayerCounter on an existing game: call its `initDb` from `upgradeTableDb` (documented for PlayerCounter; the TableCounter page only mentions `setupNewGame`).
6. With `db_undo_support`, an undo can restore an older version marker and cause `upgradeTableDb` to run again. Make changes idempotent, e.g. check `SHOW COLUMNS FROM <table> LIKE '<col>'` before adding (wiki advice).
7. From beta onward, tell BGA before releasing a schema change so real-time games can be paused; avoid schema changes if you can.

Testing an upgrade in Studio (wiki procedure): commit; check out the production revision; start a table; switch back to the new code; open the game database and in table `global` set the row with id **300** (game version; `999999999` in Studio by default) to the production version number; refresh the game page so `upgradeTableDb` runs (the value is then reset); inspect the schema.

---

## 10. Changing things on a released game

| Change | Consequence / rule |
|---|---|
| Stat id changed or stat removed | Historical data for it is lost. Never reuse a deleted id. Modify in place rather than delete + recreate. |
| New stat added | Values for games already in progress are incomplete. |
| Option id changed/removed | Breaks ongoing games, option audience statistics and the Arena configuration; coordinate with BGA. |
| Option added | Old tables return `null` from `tableOptions->get()`; code a fallback. Tell BGA which value Arena should use. |
| Preference id changed | Same "never change / never reuse" rule. |
| `dbmodel.sql` changed | Needs `upgradeTableDb` (9.4) and advance notice to BGA from beta onward. |
| New global or option read **during** play | Can break games in progress (reading only in setup is safe). |
| State ids renumbered or flow reordered | Breaks games in progress (adding states is fine). |
| `db_undo_support` turned on | Only new tables get savepoint tables. |
| Time profile values | Ignored after beta's automatic tuning. |

Group breaking changes into one release and tell BGA explicitly so the game can be briefly blocked.

---

## 11. Unclear / verify (collected)

1. Exact key names of publisher / time-profile / screen-size fields in `gameinfos.jsonc`: the names `publisher`, `publisher_website`, `publisher_bgg_id`, `bgg_id`, `fast_additional_time`, `medium_additional_time`, `slow_additional_time`, `game_interface_width` are confirmed by the `getGameinfos()` return shape in `_ide_helper.php` (see the note in 2.4). The exhaustive field list is still only in the generated file.
2. Options file name `gameoptions.json` vs `gameoptions.jsonc`; trailing-comma tolerance.
3. Option-id range 100 to 199 vs the official example referencing id 201.
4. `values` given as an array in one official options example: resulting value ids unspecified.
5. Stats doc example reads the average stat before computing it; "limited" example lacks the `table`/`player` wrapper.
6. Preference id examples outside 100 to 199 in the front-end docs; whether `onChange` fires at load.
7. Settled (confirmed against `_ide_helper.php`): `getRandomZombieChoice(array $choices): mixed`; `getBestZombieChoice(array $choices, bool $reversed = false): mixed`, ties broken randomly.
8. Legacy details recalled from old projects rather than from the documents read: `zombieTurn`, `gameinfos.inc.php` key names, `gameoptions.inc.php` (`$game_options` / `$game_preferences`), JS `this.prefs`, `ALTER TABLE player` in `dbmodel.sql`. They are here only to help recognise old code.
9. Settled (confirmed against `bga-framework.d.ts`): `playerPanels.addAutomataPlayerPanel(id: number, name: string, params: { color?: string; iconClass?: string; score?: number; }): void`.
10. Settled (confirmed against `bga-framework.d.ts`): user preference ids and values are typed `number` on the client (`get(prefId: number): number`).

---

## 12. Sources

Official (current):

- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-meta-information/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-statistics/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/table-options/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/user-preferences/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/zombie-mode/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-database-model/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/table-stats/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/player-stats/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/table-options/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/user-preferences/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/debug/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/ (undo, color preferences, `upgradeTableDb` callback)
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-state-classes/ (zombie function contract)
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/table-options/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/user-preferences/
- https://doc.studio.boardgamearena.com/framework-documentation/game-metadata/metadata/

Community wiki (older; may be outdated):

- https://en.doc.boardgamearena.com/Bots_and_Artificial_Intelligence
- https://en.doc.boardgamearena.com/Table
- https://en.doc.boardgamearena.com/Post-release_phase (schema upgrade procedure, breaking changes)
