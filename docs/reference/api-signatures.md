# BGA Studio API signature index (from the generated stubs)

**Snapshot date: 2026-12-21.** Derived only from the two files BGA Studio generates for IDE support:

- `_ide_helper.php` (PHP stubs of the server framework, 4115 lines)
- `bga-framework.d.ts` (TypeScript declarations of the client framework, 1961 lines)

BGA regenerates these files as the framework evolves. **Re-download both into every new project** (and again when something here does not match what the IDE shows) and treat the downloaded copy as the authority; this index is a snapshot.

Rules for this file: nothing is listed that the two files do not declare. Signatures are quoted exactly; the meanings are paraphrased from the doc comments. "undocumented" = the stub has no doc comment. A name missing here is **not declared in the stubs** (it may still exist at runtime, but do not code against it without testing).

## Contents

- [Part A: PHP (`_ide_helper.php`)](#part-a-php-_ide_helperphp)
  - [A1. Where each service is reachable](#a1-where-each-service-is-reachable)
  - [A2. Attributes](#a2-attributes)
  - [A3. Enums and constants](#a3-enums-and-constants)
  - [A4. Exceptions](#a4-exceptions)
  - [A5. State class base: `States\GameState`](#a5-state-class-base-statesgamestate)
  - [A6. Parameters the framework injects](#a6-parameters-the-framework-injects)
  - [A7. `Table` (the `Game` base class)](#a7-table-the-game-base-class)
  - [A8. `GamestateMachine` (`$this->gamestate`)](#a8-gamestatemachine-thisgamestate)
  - [A9. `Notify`, `NotificationMessage`](#a9-notify-notificationmessage)
  - [A10. `Db\Db`, `Db\Globals`, `Data`](#a10-dbdb-dbglobals-data)
  - [A11. `TableOptions`, `UserPreferences`, stats](#a11-tableoptions-userpreferences-stats)
  - [A12. `Logs`, `Legacy`, `Tournament`, `Debug`](#a12-logs-legacy-tournament-debug)
  - [A13. Counters](#a13-counters)
  - [A14. ItemManager](#a14-itemmanager)
  - [A15. `Helpers\Collection`, `Helpers\Json`](#a15-helperscollection-helpersjson)
  - [A16. `GameResult`](#a16-gameresult)
  - [A17. Deck (deprecated component)](#a17-deck-deprecated-component)
  - [A18. Legacy `states.inc.php` builder and state descriptor](#a18-legacy-statesincphp-builder-and-state-descriptor)
  - [A19. Global functions and legacy global classes](#a19-global-functions-and-legacy-global-classes)
- [Part B: JavaScript / TypeScript (`bga-framework.d.ts`)](#part-b-javascript--typescript-bga-frameworkdts)
  - [B1. Globals and helper functions](#b1-globals-and-helper-functions)
  - [B2. Data types](#b2-data-types)
  - [B3. The `Bga` object](#b3-the-bga-object)
  - [B4. `statusBar`](#b4-statusbar)
  - [B5. `actions`](#b5-actions)
  - [B6. `notifications` and `GameNotifQueue`](#b6-notifications-and-gamenotifqueue)
  - [B7. `states`](#b7-states)
  - [B8. `players`](#b8-players)
  - [B9. `playerPanels`, `gameArea`](#b9-playerpanels-gamearea)
  - [B10. `dialogs`, `PopinDialog`](#b10-dialogs-popindialog)
  - [B11. `images`, `sounds`](#b11-images-sounds)
  - [B12. `userPreferences`, `tableOptions`](#b12-userpreferences-tableoptions)
  - [B13. `display3D`](#b13-display3d)
  - [B14. `gameui` (`GameGui`)](#b14-gameui-gamegui)
  - [B15. `Counter` (`ebg.counter`)](#b15-counter-ebgcounter)
  - [B16. `Stock`, `DojoAnimation`, `Dojo`](#b16-stock-dojoanimation-dojo)
- [Things the stubs do NOT declare](#things-the-stubs-do-not-declare)

---

# Part A: PHP (`_ide_helper.php`)

Namespace prefix `Bga\GameFramework\` is abbreviated `BGF\` in type columns.

## A1. Where each service is reachable

`Bga\GameFramework\Bga` ("object to regroup all framework subobjects") has these public properties:

| `$this->bga->...` | Class | Also a direct property of `Table` (`$this->X` in `Game`) | Also a direct property of `States\GameState` (`$this->X` in a state class) |
|---|---|---|---|
| `db` | `Db\Db` | no | no |
| `globals` | `Db\Globals` | yes (readonly) | yes |
| `data` | `Data` | no | no |
| `notify` | `Notify` | yes (readonly) | yes |
| `logs` | `Logs` | no | no |
| `legacy` | `Legacy` | yes (readonly) | yes |
| `tournament` | `Tournament` | no | no |
| `tableOptions` | `TableOptions` | yes (readonly) | yes |
| `userPreferences` | `UserPreferences` | yes (readonly) | yes |
| `tableStats` | `TableStats` | yes | yes |
| `playerStats` | `PlayerStats` | yes | yes |
| `deckFactory` | `Components\DeckFactory` | yes (readonly) | yes |
| `itemManagerFactory` | `Components\ItemManagerFactory` | no | no |
| `counterFactory` | `Components\Counters\CounterFactory` | yes (readonly) | yes |
| `debug` | `Debug` | yes (readonly) | no |
| `playerScore` | `Components\Counters\PlayerCounter` | yes (readonly) | yes |
| `playerScoreAux` | `Components\Counters\PlayerCounter` | yes (readonly) | yes |

Other direct properties:

- `Table`: `readonly public Bga $bga`, `readonly public GamestateMachine $gamestate`.
- `States\GameState`: `public Bga $bga`, `public ?GameStateMachine $gamestate = null`.

Consequences:

- In `Game`: `$this->bga->X` works for every service; `$this->X` works only for the "yes" rows. `db`, `data`, `logs`, `tournament`, `itemManagerFactory` exist **only** under `$this->bga`.
- In a state class: `$this->bga->X` and `$this->gamestate` are declared directly on the state object, so `$this->game->bga->X` is not required. The same five services exist only under `$this->bga`. `$this->game` is whatever your own constructor promotes (the base constructor takes `$game` but the stub does not declare a `game` property).
- Deprecation messages in the stubs consistently name the `$this->bga->...` form as the replacement.

## A2. Attributes

| Attribute (FQCN) | Target | Constructor | Meaning |
|---|---|---|---|
| `BGF\States\PossibleAction` | method | none (`class PossibleAction {}`) | undocumented in the stub (marks an action method of a state class) |
| `BGF\Actions\CheckAction` | method | `(public bool $enabled = true)` | undocumented |
| `BGF\Actions\Debug` | method | `(public bool $reload = false)` | undocumented; only parameter is `reload` |
| `BGF\Actions\Types\IntParam` | parameter | `(?string $name = null, public ?int $min = null, public ?int $max = null)` | `getValue(string $paramName): int` |
| `BGF\Actions\Types\BoolParam` | parameter | `(?string $name = null)` | `getValue(string $paramName): bool` |
| `BGF\Actions\Types\FloatParam` | parameter | `(?string $name = null, public ?float $min = null, public ?float $max = null)` | `getValue(string $paramName): float` |
| `BGF\Actions\Types\IntArrayParam` | parameter | `(?string $name = null, public ?int $min = null, public ?int $max = null)` | `getValue(string $paramName): array` |
| `BGF\Actions\Types\StringParam` | parameter | `(?string $name = null, public ?bool $alphanum = false, public ?bool $alphanum_dash = false, public ?bool $base64 = false, public ?array $enum = null)` | `getValue(string $paramName): string` |
| `BGF\Actions\Types\JsonParam` | parameter | `(?string $name = null, public ?bool $associative = true, public ?bool $alphanum = true, public ?string $class = null)` | `getValue(string $paramName): mixed` |
| `BGF\Components\ItemManager\Item` | class | `(public ?string $tableName = null)` | Marks a class as an item managed by ItemManager; `tableName` = DB table name |
| `BGF\Components\ItemManager\ItemField` | property | `(public ?ItemFieldKind $kind = null, ?string $type = null, ?string $dbField = null, public bool $serialize = false, public int $locationIndex = 0)` | Describes a persisted item field (see A14) |

None of the parameter-attribute classes carries a doc comment; the stubs give only their shapes.

## A3. Enums and constants

| Enum | Cases (backing value) |
|---|---|
| `BGF\StateType: string` | `ACTIVE_PLAYER` (`'activeplayer'`), `MULTIPLE_ACTIVE_PLAYER` (`'multipleactiveplayer'`), `PRIVATE` (`'private'`), `GAME` (`'game'`), `MANAGER` (`'manager'`). Builder doc: `MANAGER` "should not be used, except for setup and end game states". |
| `BGF\Components\ItemManager\ItemFieldKind: string` | `ID` (`'id'`), `LOCATION` (`'location'`), `ORDER` (`'order'`) |
| `BGF\Components\Counters\CounterVisibility: string` | `VISIBLE` (`'visible'`), `SELF` (`'self'`), `HIDDEN` (`'hidden'`) |

Global constants declared:

| Constant | Value | Meaning |
|---|---|---|
| `APP_GAMEMODULE_PATH`, `APP_BASE_PATH` | `""` | Dummy values for autocomplete |
| `AT_int` 0, `AT_posint` 1, `AT_float` 2, `AT_email` 3, `AT_url` 4, `AT_bool` 5, `AT_enum` 6, `AT_alphanum` 7, `AT_numberlist` 13, `AT_alphanum_dash` 27, `AT_json` 32, `AT_base64` 33 | ints | Legacy `getArg` argument types |
| `FEX_NOCODE` | 100 | **Deprecated**: use the namespaced exceptions, which need no FEX code |

**No state-id constant is declared** (no `ST_END_GAME`, no `ST_BGA_GAME_SETUP`). The only state-id facts in the stubs are in `GameStateBuilder` doc comments: the setup state "should have id 1", the end-score state is "usually, id 98", the game-end state "should have id 99". (The generated skeleton defines its own `const ST_END_GAME = 99;` at the top of `modules/php/States/EndScore.php`; that is project code, not framework API.)

## A4. Exceptions

Namespaced (current). All three extend `\Exception` and have `__construct(string|NotificationMessage $message)`.

| Class | Meaning |
|---|---|
| `Bga\GameFramework\UserException` | Shown to players, not written to production logs (expected errors). Message should be translated (`clienttranslate`). |
| `Bga\GameFramework\SystemException` | Not shown to players, written to production logs (unexpected errors). Not translated. |
| `Bga\GameFramework\VisibleSystemException` | Shown to players **and** logged (unexpected errors); meant only to give the developer more detail on a complex bug. Not translated. |
| `Bga\GameFramework\Components\Counters\OutOfRangeCounterException` | abstract, extends `SystemException`; thrown by counters outside min/max |
| `Bga\GameFramework\Components\Counters\UnknownPlayerException` | abstract, extends `SystemException`; thrown by `PlayerCounter` for a player not initialised by `initDb` |

Legacy global classes (all **deprecated**):

| Class | Extends | Constructor | Replacement |
|---|---|---|---|
| `feException` | `Exception` | `($message, $expected = false, $visibility = true, $code=100, $publicMsg='', public ?array $args = null)` | any of the three namespaced classes |
| `BgaSystemException` | `feException` | `($message, $code=100, ?array $args = null)` | `SystemException` |
| `BgaVisibleSystemException` | `BgaSystemException` | `($message, $code=100, ?array $args = null)` | `VisibleSystemException` |
| `BgaUserException` | `BgaVisibleSystemException` | `($message, $code=100, ?array $args = null)` | `UserException` |

Note: several `@throws` comments in the stubs still name `\BgaSystemException` (e.g. `checkAction`, `Globals::inc`, the legacy DB helpers).

## A5. State class base: `States\GameState`

`abstract class Bga\GameFramework\States\GameState`. Properties: see A1.

Constructor (exact):

```php
public function __construct(
    /*protected*/ \Bga\GameFramework\Table $game,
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

- Doc comment: `$initialPrivate` is `int|class-string<States\GameState>|null`.
- There are exactly nine parameters. No `action`, `args` or `possibleActions` parameter exists on the state-class constructor (those exist only on the legacy builder, A18).
- All parameters after `$game` are promoted public properties, so `$this->id`, `$this->type`, `$this->name`, ... are readable on a state object.

| Method | Signature | Meaning |
|---|---|---|
| `getRandomZombieChoice` | `public function getRandomZombieChoice(array $choices): mixed` | Zombie level 1: returns one random entry of `$choices` (documented as an array of choice keys). |
| `getBestZombieChoice` | `public function getBestZombieChoice(array $choices, bool $reversed = false): mixed` | Zombie level 2: `$choices` is `choiceKey => points`; returns a **random one among the top-scoring keys**. `$reversed = true` makes the lowest points the best. |

`getArgs`, `onEnteringState`, `zombie` and the `act*` methods are not declared on the base class (they are discovered by name on your subclass).

## A6. Parameters the framework injects

The stubs do not contain a formal list. What they do state:

| Name | Where the stubs mention it |
|---|---|
| `$currentPlayerId` | "magical $currentPlayerId, in act functions or getAllDatas" (doc of `getActivePlayerId` and `getCurrentPlayerId`); also in the deprecation notes of `getCurrentPlayerColor` / `getCurrentPlayerName` |
| `$currentPlayerNo` | deprecation note of `getCurrentPlayerName` ("getPlayerNameByNo if you use $currentPlayerNo") |
| `$activePlayerId` | deprecation note of `getActivePlayerName` ("$activePlayerId magic param") |
| `$activePlayerNo` | same note ("getPlayerNameByNo if you use $activePlayerNo") |

`array $args`, `$playerId` / `$playerNo` (private states, zombie) and the snake_case aliases come from the prose docs, not from the stubs.

## A7. `Table` (the `Game` base class)

`abstract class Bga\GameFramework\Table`. A deprecated global alias `abstract class Table extends \Bga\GameFramework\Table {}` exists for compatibility.

### Callbacks you implement or override

| Member | Signature | Meaning |
|---|---|---|
| constructor | `public function __construct()` | Default constructor. |
| `setupNewGame` | `abstract protected function setupNewGame($players, $options = []);` | Called once when a table starts. `$players` is `array<int, array{ player_name: string, player_colors: array<string> }>`. Returns "the first state (id or class)". |
| `getAllDatas` | commented out in the stub: `//abstract protected function getAllDatas(): array;` | Full data for a page (re)load; `players` key is reserved. |
| `getGameProgression` | `public function getGameProgression() //: int` | Integer 0..100; called when entering a state with `updateGameProgression` true. |
| `upgradeTableDb` | `public function upgradeTableDb($from_version)` | DB migration after a production release. |
| `getSpecificColorPairings` | `public function getSpecificColorPairings(): array` | Optional map preference colour => game colour or list of colours (`array<string, ?string>` in the doc). |
| `initTable` | `protected function initTable(): void` | Called before every PHP entry point (not before `arg*` methods); empty by default. |
| `zombieTurn` | commented out: `//abstract protected function zombieTurn(array $state, int $active_player): void;` | Legacy zombie hook. |

### Players

| Method | Signature | Meaning |
|---|---|---|
| `getPlayersNumber` | `final public function getPlayersNumber(): int` | Number of players at the table. |
| `getPlayerCount` | `final public function getPlayerCount(): int` | Alias of `getPlayersNumber` (not marked deprecated). |
| `getPlayerNameById` | `final public function getPlayerNameById(int $player_id): string` | Name by id. |
| `getPlayerNameByNo` | `final public function getPlayerNameByNo(int $playerNo): string` | Name by player number. |
| `getPlayerColorById` | `final public function getPlayerColorById(int $player_id): string` | Colour by id. |
| `getPlayerNoById` | `final public function getPlayerNoById(int $player_id): int\|string` | Player number; documented as "typed as string": cast to int. |
| `getPlayerIdByNo` | `public function getPlayerIdByNo(int $playerNo): int` | Id by player number. |
| `loadPlayersBasicInfos` | `final public function loadPlayersBasicInfos(): array` | Generic player data keyed by id. Fields per the doc: `player_id`, `player_name`, `player_color`, `player_no`, `player_is_admin`, `player_next_notif_no`, `player_enter_game`, `player_ai`, `player_beginner` (strings); `player_zombie`, `player_eliminated`, `concede` (ints). |
| `reloadPlayersBasicInfos` | `final public function reloadPlayersBasicInfos(): void` | Initialise or reload that data. |
| `getActivePlayerId` | `final public function getActivePlayerId(): string/*\|int*/` | Stored active player id **as a string**, whatever the state type; the doc recommends the injected parameter instead. |
| `getCurrentPlayerId` | `final public function getCurrentPlayerId(bool $bReturnNullIfNotLogged = false): string/*\|int*/` | Id of the request author, as a string; the doc recommends the injected `$currentPlayerId`. Not marked deprecated. |
| `isSpectator` | `final public function isSpectator(): bool` | Is the current player a spectator. |
| `isCurrentPlayerZombie` | `final public function isCurrentPlayerZombie(): bool` | Is the current player a zombie; throws if the current player is a spectator. Not marked deprecated. |
| `getNextPlayerTable` | `final public function getNextPlayerTable(): array` | Map player => next player; key 0 => first player. |
| `getPrevPlayerTable` | `final public function getPrevPlayerTable(): array` | Map player => previous player. |
| `getPlayerAfter` | `final public function getPlayerAfter(int $playerId): int` | Next player id in natural order. |
| `getPlayerBefore` | `final public function getPlayerBefore(int $playerId): int` | Previous player id in natural order. |
| `createNextPlayerTable` | `final public function createNextPlayerTable(array $players, bool $bLoop = true): array` | Next-player map for a custom order (does not change the DB); index 0 => first element. |
| `activeNextPlayer` | `final public function activeNextPlayer(): int\|string` | Make the next player active; returns the new active player id. Must be followed by a state transition in the same action. |
| `activePrevPlayer` | `final public function activePrevPlayer(): int` | Same for the previous player. |
| `eliminatePlayer` | `final public function eliminatePlayer(int $player_id): void` | Eliminate a player so they can leave before the game ends. |
| `giveExtraTime` | `final public function giveExtraTime(int $playerId, ?int $specificTime = null): void` | Give standard extra time to a player. |
| `reattributeColorsBasedOnPreferences` | `final public function reattributeColorsBasedOnPreferences(array $players, array $colors): void` | Re-assign colours from player preferences. |
| `logTextForModeration` | `final public function logTextForModeration(int $player_id, string $message): void` | Record free text so players can report it; no visible effect. |

### State / action helpers

| Method | Signature | Meaning |
|---|---|---|
| `checkAction` | `final public function checkAction(string $actionName, bool $bThrowException = true): bool` | Can the current player do this action in the current state; throws unless the flag is false. |
| `stMakeEveryoneActive` | `final public function stMakeEveryoneActive(): void` | Ready-made `st` method that calls `setAllPlayersMultiactive()`. |
| `undoSavepoint` | `final public function undoSavepoint(): void` | Save the whole game situation as an undo save point. |
| `undoRestorePoint` | `final public function undoRestorePoint(): void` | Restore the saved situation. |
| `applyDbUpgradeToAllDB` | `final public function applyDbUpgradeToAllDB(string $sql): void` | Apply an SQL upgrade; use `DBPREFIX_<table_name>` for all tables. |
| `getGameinfos` | `final public function getGameinfos(): array` | Game information (see key list below). |
| `getGenericGameInfos` | `function getGenericGameInfos(string $api, array $args = []) : array` | Only for authorised games using an external API. |
| `getBgaEnvironment` | `final public static function getBgaEnvironment(): string` | `"studio"` or `"prod"`; debug purposes only. |

`getGameinfos()` keys per the doc comment: `game_name`, `publisher`, `publisher_website`, `publisher_bgg_id` (strings), `bgg_id` (int), `players` (`array<int>`), `suggest_player_number` (`?array<int>`), `not_recommend_player_number` (`?array<int>`), `estimated_duration`, `fast_additional_time`, `medium_additional_time`, `slow_additional_time` (ints), `tie_breaker_description` (string), `losers_not_raned` (bool; spelled that way in the stub, presumably `losers_not_ranked`), `solo_mode_ranked` (bool), `is_coop` (int), `language_dependency` (bool), `player_colors` (`array<string>`), `favorite_colors_support` (bool), `disable_player_order_swap_on_rematch` (bool), `game_interface_width` (`array{ min: int, autoscale?: bool|'viewport' }`).

### Logging

| Method | Signature | Meaning |
|---|---|---|
| `debug` | `final public function debug(string $message): void` | Debug message; appears only if needed. |
| `trace` | `final public function trace(string $message): void` | Standard log message (INFO level). |
| `warn` | `final public function warn(string $message): void` | Warning; appears in production. |
| `error` | `final public function error(string $message): void` | Error; appears in production. |
| `dump` | `final public function dump(string $prefix, mixed $object): void` | Dump an object with a prefix. |

### Legacy DB helpers (static)

| Method | Signature | Status / replacement |
|---|---|---|
| `DbQuery` | `final public static function DbQuery(string $sql): \PDOStatement\|true` | deprecated: `$this->bga->db->execute()` |
| `DbGetLastId` | `final public static function DbGetLastId(): int` | deprecated: `$this->bga->db->getLastInsertId()` |
| `DbAffectedRow` | `final public static function DbAffectedRow(): int` | deprecated: `$this->bga->db->getNumAffectedRows()` |
| `getUniqueValueFromDB` | `final public static function getUniqueValueFromDB(string $sql): mixed` | deprecated: `$this->bga->db->getValue()` |
| `getObjectFromDB` | `final public static function getObjectFromDB(string $sql): ?array` | deprecated: `$this->bga->db->getObject()` |
| `getObjectListFromDB` | `final public static function getObjectListFromDB(string $sql, bool $bUniqueValue = false): array` | deprecated: `getObjectList()` or `getSingleValueList()` |
| `getCollectionFromDB` | `final public static function getCollectionFromDB(string $sql, bool $bSingleValue = false): array` | deprecated: `getCollection()` or `getSingleValueCollection()` |
| `getNonEmptyCollectionFromDB` | `final public static function getNonEmptyCollectionFromDB(string $sql): array` | no replacement named; throws if empty |
| `getNonEmptyObjectFromDB` | `final public static function getNonEmptyObjectFromDB(string $sql): array` | no replacement named; throws if no row |
| `getDoubleKeyCollectionFromDB` | `final public static function getDoubleKeyCollectionFromDB(string $sql, bool $bSingleValue = false): array` | no replacement named |
| `escapeStringForDB` | `final public static function escapeStringForDB(string $string): string` | legacy escaping; new queries bind parameters with `$this->bga->db` |

(The stubs write "deprecated Use ..." in the comment text of these helpers without the `@deprecated` tag.)

### Other deprecated `Table` members

| Member | Signature | Replacement named by the stub |
|---|---|---|
| `getActivePlayerName` | `final public function getActivePlayerName(): string` | `getPlayerNameById($activePlayerId)` / `getPlayerNameByNo` with the injected parameter |
| `getCurrentPlayerName` | `final public function getCurrentPlayerName($bReturnEmptyIfNotLogged = false): string` | `getPlayerNameById($currentPlayerId)` / `getPlayerNameByNo` |
| `getCurrentPlayerColor` | `final public function getCurrentPlayerColor(): string` | `getPlayerColorById($currentPlayerId)` |
| `getGameLanguage` | `final public function getGameLanguage(): int` | `$this->bga->tableOptions->getGameLanguage()` |
| `isAsync` | `final public function isAsync(): bool` | `$this->bga->tableOptions->isTurnBased()` |
| `isRealtime` | `final public function isRealtime(): bool` | `$this->bga->tableOptions->isRealTime()` |
| `getGameUserPreference` | `final public function getGameUserPreference(int $playerId, int $prefId): ?int` | `$this->bga->userPreferences->get(int $playerId, int $prefId)` |
| `initGameStateLabels` | `final protected function initGameStateLabels(array $labels): void` | `$this->bga->globals` (different DB table: keep the old API on games already in production unless you migrate the data) |
| `setGameStateInitialValue` | `final public function setGameStateInitialValue(string $label, int $value): void` | same |
| `getGameStateValue` | `final public function getGameStateValue(string $label, ?int $default = null): int\|string` | same |
| `setGameStateValue` | `final public function setGameStateValue(string $label, int $value): void` | same |
| `incGameStateValue` | `final public function incGameStateValue(string $label, int $increment): int` | same |
| `initStat` | `final public function initStat(string $tableOrPlayer, string $name, int $value, ?int $playerId = null): void` | `tableStats->init` / `playerStats->init` |
| `setStat` | `final public function setStat(int $value, string $name, ?int $player_id = null, bool $bDoNotLoop = false): void` | `tableStats->set` / `playerStats->set` |
| `incStat` | `final public function incStat(int $inc, string $name, ?int $playerId = null, bool $bDoNotLoop = false): void` | `tableStats->inc` / `playerStats->inc` |
| `getStat` | `final public function getStat(string $name, ?int $player_id = null): int` | `tableStats->get` / `playerStats->get` |
| `notifyAllPlayers` | `final public function notifyAllPlayers(string $notificationType, string $notificationLog, array $notificationArgs): void` | `$this->bga->notify->all` |
| `notifyPlayer` | `final public function notifyPlayer(int $playerId, string $notificationType, string $notificationLog, array $notificationArgs): void` | `$this->bga->notify->player` |
| `storeLegacyData` | `final public function storeLegacyData(int $playerId, string $key, array $data, int $ttl = 365): void` | `legacy->set(string $key, int $playerId, mixed $value, int $ttl = 365)` (parameter order changed) |
| `retrieveLegacyData` | `final public function retrieveLegacyData($playerId, $key): array` | `legacy->get(...)` (order changed; returns real data, not JSON) |
| `removeLegacyData` | `final public function removeLegacyData(int $playerId, string $key): void` | `legacy->delete(string $key, int $playerId)` (order changed) |
| `storeLegacyTeamData` | `final public function storeLegacyTeamData(array $data, int $ttl = 365): void` | `legacy->setTeam(mixed $value, int $ttl = 365)` |
| `retrieveLegacyTeamData` | `final public function retrieveLegacyTeamData(): array` | `legacy->getTeam(mixed $defaultValue = null)` |
| `removeLegacyTeamData` | `final public function removeLegacyTeamData(): void` | the stub says `legacy->delete` (the team method on `Legacy` is `deleteTeam()`) |
| `getNew` | `protected function getNew(string $objectName): \Bga\GameFramework\Components\Deck` | `$this->bga->deckFactory->createDeck($tableName)`; argument must be `'module.common.deck'` |
| `_` | `final public function _(string $text): string` | `clienttranslate` |

## A8. `GamestateMachine` (`$this->gamestate`)

`abstract class Bga\GameFramework\GamestateMachine`. In the tables, "target" = transition name, state id, or state class name, as described in each doc comment.

| Method | Signature | Meaning |
|---|---|---|
| `changeActivePlayer` | `final public function changeActivePlayer(int $playerId): void` | Make any player active; must be followed by a transition in the same action. |
| `checkPossibleAction` | `final public function checkPossibleAction(string $action_name): void` | Like `Table::checkAction()` but does not check that the current player is active. One parameter, returns nothing. |
| `getActivePlayerList` | `final public function getActivePlayerList(): array` | Active player ids **as strings**: empty in a game state, one in an active-player state, several in a multi-active state. |
| `isMultiactiveState` | `final public function isMultiactiveState(): bool` | Is the main state `MULTIPLE_ACTIVE_PLAYER`. |
| `isMutiactiveState` | `final public function isMutiactiveState(): bool` | **Deprecated** misspelling: use `isMultiactiveState`. |
| `isPlayerActive` | `final public function isPlayerActive(int $player_id): bool` | Is that player active now (state type taken into account). |
| `nextState` | `final public function nextState(string $transition = ''): void` | Follow a **transition name** (not a state name). |
| `jumpToState` | `final public function jumpToState(int\|string $next_state): void` | Jump to a state id or state class name. Advanced; one parameter only. |
| `reloadState` | `final public function reloadState(): array` | Reload the current state; returns the state array. |
| `setAllPlayersMultiactive` | `final public function setAllPlayersMultiactive(): void` | Activate all playing players and notify. |
| `setAllPlayersNonMultiactive` | `final public function setAllPlayersNonMultiactive(string $next_state): bool` | Deactivate everybody and transition. Typed `string` (doc: transition name, state id, or class name). |
| `setPlayerNonMultiactive` | `final public function setPlayerNonMultiactive(int $player, int\|string\|callable $nextState): bool` | Deactivate one player; if it was the last, go to the target. Returns whether the call moved to the next state. |
| `setPlayersMultiactive` | `final public function setPlayersMultiactive(array $players, int\|string\|callable $nextState, bool $bInactivePlayersNotOnTheList = false): bool` | Activate the listed players; with the flag, deactivate the others; empty list => go to the target. Returns whether it moved to the next state. |
| `updateMultiactiveOrNextState` | `final public function updateMultiactiveOrNextState(int\|string\|callable $nextStateIfNone): void` | Send the multi-active update after manual DB changes; not needed after the setters. |
| `initializePrivateState` | `final public function initializePrivateState(int $playerId): void` | Put one active player into the master state's initial private state. |
| `initializePrivateStateForAllActivePlayers` | `final public function initializePrivateStateForAllActivePlayers(): void` | Same for all active players. |
| `initializePrivateStateForPlayers` | `final public function initializePrivateStateForPlayers(array $playerIds): void` | Same for a list of ids. |
| `nextPrivateState` | `final public function nextPrivateState(int $playerId, int\|string $transition): void` | Move one player to another private state; target = transition name, state id, or class name. |
| `nextPrivateStateForAllActivePlayers` | `final public function nextPrivateStateForAllActivePlayers(int\|string $transition): void` | Same for all active players. |
| `nextPrivateStateForPlayers` | `final public function nextPrivateStateForPlayers(array $playerIds, int\|string $transition): void` | Same for a list of ids. |
| `setPrivateState` | `final public function setPrivateState(int $playerId, int\|string $newStateId): void` | Set a private state directly (id or class name), no transition check. |
| `unsetPrivateState` | `final public function unsetPrivateState(int $playerId): void` | Clear one player's private state. |
| `unsetPrivateStateForAllPlayers` | `final public function unsetPrivateStateForAllPlayers(): void` | Clear all private states. |
| `unsetPrivateStateForPlayers` | `final public function unsetPrivateStateForPlayers(array $playerIds): void` | Clear for a list of ids. |
| `getCurrentState` | `public function getCurrentState(?int $playerId): ?GameState` | State descriptor (A18) for a player, private state included. |
| `getCurrentStateClass` | `public function getCurrentStateClass(?int $playerId): ?States\GameState` | State class instance for a player. |
| `getCurrentStateId` | `public function getCurrentStateId(?int $playerId): ?int` | State id for a player. |
| `getCurrentMainState` | `public function getCurrentMainState(): ?GameState` | Main state descriptor, ignoring private states. |
| `getCurrentMainStateClass` | `public function getCurrentMainStateClass(): ?States\GameState` | Main state class instance. |
| `getCurrentMainStateId` | `public function getCurrentMainStateId(): ?int` | Main state id. |
| `runStateClassZombie` | `public function runStateClassZombie(GameState $state, int $playerId): void` | Run a state's zombie function and use its return value to redirect. |
| `getPrivateState` | `final public function getPrivateState(int $playerId): array` | **Deprecated**: use `getCurrentState($playerId)`. |
| `state` | `final public function state(bool $bSkipStateArgs = false, bool $bOnlyVariableContent = false, bool $bSkipReflexionTimeLoad = false): array` | **Deprecated**: use `getCurrentMainState()` or `getCurrentState(int $playerId)`. |
| `state_id` | `final public function state_id(): int` | **Deprecated**: use `getCurrentMainStateId()` or `getCurrentStateId(int $playerId)`. |
| `getStatesAsArray` | `public function getStatesAsArray(): array` | **Deprecated**: use `getCurrentMainState()` / `getCurrentState(int $playerId)`. |

## A9. `Notify`, `NotificationMessage`

`abstract class Bga\GameFramework\Notify`

| Method | Signature | Meaning |
|---|---|---|
| `all` | `public function all(string $notifName, string \| NotificationMessage $message = '', array $args = []): void` | Notify all players and spectators. |
| `player` | `public function player(int $playerIdOrNo, string $notifName, string \| NotificationMessage $message = '', array $args = []): void` | Notify one player (id, or number when `useNo` is on). |
| `setUseNo` | `public function setUseNo(bool $useNo): void` | Targets are player numbers (true) or ids (false). |
| `addDecorator` | `public function addDecorator(callable $fn): void` | Register `function(string $message, array $args): array`, applied to args on each notification. |
| `alwaysMergePrivate` | `public function alwaysMergePrivate(): void` | Merge all `_private` data into the args; per-notification alternative is `_merge_private => true`. |

`class Bga\GameFramework\NotificationMessage`: `public function __construct(public string $message = '', public array $args = [])`. Both arguments are optional, so `new NotificationMessage()` is an empty message.

## A10. `Db\Db`, `Db\Globals`, `Data`

`abstract class Bga\GameFramework\Db\Db` (`$this->bga->db`). SQL with bound values on game-owned tables; the framework manages the transaction; `FOR UPDATE` queries are rejected. Refused tables (case-insensitive): `gamelog`, `global`, `player`, `playermultiactive`, `replaysavepoint`, `stats`, and any name starting with `bga_`, `zz_savepoint_` or `zz_replay`. `$params` = zero-indexed values for `?` placeholders or a map for named placeholders; values `bool|float|int|string|null`.

| Method | Signature | Meaning |
|---|---|---|
| `execute` | `abstract public function execute(string $sql, array $params = []): void;` | INSERT / UPDATE / DELETE / REPLACE. |
| `getValue` | `abstract public function getValue(string $sql, array $params = []): ?string;` | One column of at most one row, or null. |
| `getObject` | `abstract public function getObject(string $sql, array $params = []): ?array;` | At most one row as an associative array, or null. |
| `getObjectList` | `abstract public function getObjectList(string $sql, array $params = []): array;` | All rows as a list of associative arrays. |
| `getSingleValueList` | `abstract public function getSingleValueList(string $sql, array $params = []): array;` | List of values from a one-column result. |
| `getCollection` | `abstract public function getCollection(string $sql, array $params = []): array;` | Rows keyed by the first selected column. |
| `getSingleValueCollection` | `abstract public function getSingleValueCollection(string $sql, array $params = []): array;` | Exactly two columns: map first => second. |
| `getLastInsertId` | `abstract public function getLastInsertId(): int;` | Generated insert id (throws if it does not fit a PHP int). |
| `getNumAffectedRows` | `abstract public function getNumAffectedRows(): int;` | Rows affected by the last operation. |

All fetched values are typed `string|null`.

`abstract class Bga\GameFramework\Db\Globals` (`$this->bga->globals`)

| Method | Signature | Meaning |
|---|---|---|
| `set` | `public function set(string $name, mixed $value): void` | Store a value. |
| `get` | `public function get(string $name, mixed $defaultValue = null, ?string $class = null): mixed` | Read; default when absent; `$class` returns a typed object. |
| `getAll` | `public function getAll(string ...$names): array` | All variables, or the named subset. |
| `has` | `public function has(string $name): bool` | Does the key exist. |
| `inc` | `public function inc(string $name, int $step): int` | Increment; throws if the value is not numeric. |
| `delete` | `public function delete(string ...$names): void` | Delete variables. |

`abstract class Bga\GameFramework\Data` (`$this->bga->data`)

| Method | Signature | Meaning |
|---|---|---|
| `loadFile` | `public function loadFile(string $relativePath): string` | Raw contents of a file under `data/` (path with `/`). Throws `SystemException`. |
| `loadJson` | `public function loadJson(string $relativePath): mixed` | Decoded JSON (JSONC for `.jsonc`); objects become associative arrays. Throws `SystemException` or `\JsonException`. |

## A11. `TableOptions`, `UserPreferences`, stats

`abstract class Bga\GameFramework\TableOptions`

| Method | Signature | Meaning |
|---|---|---|
| `get` | `public function get(int $optionId): ?int` | Option value, or null if the option does not exist on this table. |
| `set` | `public function set(int $optionId, int $value): void` | Only for Random options, to record the selected value. |
| `isTurnBased` | `public function isTurnBased(): bool` | Turn-based table. |
| `isRealTime` | `public function isRealTime(): bool` | Real-time table. |
| `getGameVersion` | `public function getGameVersion(): int` | Current game version. |
| `getGameLanguage` | `public function getGameLanguage(): ?int` | Selected language index from gameinfos, or null. |

`abstract class Bga\GameFramework\UserPreferences`: `function get(int $playerId, int $prefId): ?int` (cached preference value, null if unset).

`abstract class Bga\GameFramework\TableStats`

| Method | Signature | Meaning |
|---|---|---|
| `init` | `public function init(string\|array $nameOrNames, int\|float\|bool $value): void` | Create stat(s) with a default value. |
| `set` | `public function set(string $name, int\|float\|bool $value): void` | Set. |
| `inc` | `public function inc(string $name, int\|float $delta): void` | Increment. |
| `get` | `public function get(string $name): int\|float\|bool` | Read. |

`abstract class Bga\GameFramework\PlayerStats`

| Method | Signature | Meaning |
|---|---|---|
| `setUseNo` | `public function setUseNo(bool $useNo): void` | Player arguments are numbers (true) or ids (false). |
| `init` | `public function init(string\|array $nameOrNames, int\|float\|bool $value, bool $updateTableStat = false): void` | Create stat(s); optionally also the same-named table stat. |
| `set` | `public function set(string $name, int\|float\|bool $value, int $playerIdOrNo): void` | Set for one player. |
| `setAll` | `public function setAll(string $name, int\|float\|bool $value): void` | Set for every player. |
| `inc` | `public function inc(string $name, int\|float $delta, int $playerIdOrNo, bool $updateTableStat = false): void` | Increment for one player; optionally also the table stat. |
| `incAll` | `public function incAll(string $name, int\|float $delta): void` | Increment for every player. |
| `get` | `public function get(string $name, int $playerIdOrNo): int\|float\|bool` | Read. |
| `getAll` | `public function getAll(string $name): array` | Values keyed by id or number. |

## A12. `Logs`, `Legacy`, `Tournament`, `Debug`

`abstract class Bga\GameFramework\Logs`

| Method | Signature | Meaning |
|---|---|---|
| `getCurrentMoveId` | `function getCurrentMoveId(): int` | Move id of the current action, to store with undo data. |
| `remove` | `function remove(int $startMoveId): void` | Remove all logs from that stored move id onward. |

`abstract class Bga\GameFramework\Legacy`

| Method | Signature | Meaning |
|---|---|---|
| `get` | `public function get(string $key, int $playerId, mixed $defaultValue = null): mixed` | Cross-table data for a player (0 = shared by all tables). Costly: call rarely. |
| `set` | `public function set(string $key, int $playerId, mixed $value, int $ttl = 365): void` | Store; only when the game is over (last action). 64k total per user+game. |
| `delete` | `public function delete(string $key, int $playerId): void` | Remove a key. |
| `getTeam` | `public function getTeam(mixed $defaultValue = null): mixed` | Team data. |
| `setTeam` | `public function setTeam(mixed $value, int $ttl = 365): void` | Store team data; only when the game is over. |
| `deleteTeam` | `public function deleteTeam(): void` | Remove team data. |

`abstract class Bga\GameFramework\Tournament`

| Method | Signature | Meaning |
|---|---|---|
| `isTournament` | `public function isTournament(): bool` | Is this table a tournament encounter. |
| `getInfo` | `public function getInfo(): array` | `id?`, `name?`, `championship_name?`, `oot_options?`, `tournament_group?`, `tournament_parent_id?`, `avatar?`; empty outside a tournament. |
| `getSeedInfo` | `public function getSeedInfo(): array` | `tournament_seed?`, `step_seed?`, `parent_tournament_seed?`; empty outside a tournament. |
| `storePlayerGameData` | `public function storePlayerGameData(int $playerId, string $key, mixed $data): void` | Store per-player tournament data (64 KiB cumulative). |
| `retrievePlayerGameData` | `public function retrievePlayerGameData(int $playerId, string $key): null\|string\|array` | Read; `%` in the key returns a key/value array. |
| `removePlayerGameData` | `public function removePlayerGameData(int $playerId, string $key): void` | Remove. |

`abstract class Bga\GameFramework\Debug`: `public function playUntil(callable $fn): void` (plays zombie moves until `$fn(int $iterations): bool` returns true; count starts at 0).

## A13. Counters

`final class Bga\GameFramework\Components\Counters\CounterFactory`

| Method | Signature | Meaning |
|---|---|---|
| `createPlayerCounter` | `public function createPlayerCounter(string $name, ?int $min = 0, ?int $max = null, CounterVisibility\|callable $visibility = CounterVisibility::VISIBLE, bool $useNo = false, ?bool $strict = null,): PlayerCounter` | One value per player. `$strict`: validate the player id/number passed to methods. |
| `createTableCounter` | `public function createTableCounter(string $name, ?int $min = 0, ?int $max = null): TableCounter` | One value for the table. |

`abstract class ...\Counters\PlayerCounter`

| Method | Signature | Meaning |
|---|---|---|
| `initDb` | `public function initDb(array $playerIdsOrNos, int $initialValue = 0): void` | Create the DB rows; call in `setupNewGame`. |
| `get` | `public function get(int $playerIdOrNo): int` | Current value; throws `UnknownPlayerException`. |
| `set` | `public function set(int $playerIdOrNo, int $value, ?NotificationMessage $message = new NotificationMessage()): int` | Set and notify the front; returns the new value. |
| `inc` | `public function inc(int $playerIdOrNo, int $inc, ?NotificationMessage $message = new NotificationMessage()): int` | Increment and notify (no notification when `$inc` is 0); returns the new value. |
| `setAll` | `public function setAll(int $value, ?NotificationMessage $message = new NotificationMessage()): int` | Set for all players and notify; "returns the new value". |
| `getAll` | `public function getAll(): array` | `playerId or playerNo => value`. |
| `getMin` | `public function getMin(): int` | "Return the lowest value." |
| `getMax` | `public function getMax(): int` | "Return the highest value." |
| `fillResult` | `public function fillResult(array &$result, ?string $fieldName = null, ?int $currentPlayerId = null)` | For `getAllDatas`: writes the value into each `$result["players"]` entry; `$currentPlayerId` needed for self visibility. |
| `isVisible` / `isHidden` / `isSelf` | `public function isVisible(): bool` (same shape for the others) | Resolved visibility; evaluates the callback on each call. |
| `setVisibility` | `public function setVisibility(CounterVisibility\|callable $visibility): void` | Change visibility; sends no notification. |
| `setUseNo` | `public function setUseNo(bool $useNo): void` | Input is player number (true) or id (false). |
| `setStrict` | `public function setStrict(bool $strict): void` | Validate that the id/number exists in the game. |

`abstract class ...\Counters\TableCounter`

| Method | Signature | Meaning |
|---|---|---|
| `initDb` | `public function initDb(int $initialValue = 0)` | Create the DB row; call in `setupNewGame`. |
| `get` | `public function get(): int` | Current value. |
| `set` | `public function set(int $value, ?NotificationMessage $message = new NotificationMessage()): int` | Set and notify. |
| `inc` | `public function inc(int $inc, ?NotificationMessage $message = new NotificationMessage()): int` | Increment and notify (none when 0). |
| `fillResult` | `public function fillResult(array &$result, ?string $fieldName = null)` | For `getAllDatas`. |

The `$message` parameter is **optional** on every `set` / `inc` / `setAll`: the default is an empty `NotificationMessage` (notification without log line); `null` means no notification at all, so the front end is not updated.

## A14. ItemManager

Namespace `Bga\GameFramework\Components\ItemManager` contains `Item`, `ItemField`, `ItemFieldKind`, `ItemLocation`, `Location`, `ItemManager`.

`ItemField` public properties: `string $name`, `string $type`, `string $dbField`, `?string $class = null` (class for typed JSON fields), plus the promoted `kind`, `serialize`, `locationIndex`.

`class ItemLocation`

| Member | Signature | Meaning |
|---|---|---|
| constructor | `public function __construct(public string\|int $name, public bool $randomPick = false, string\|int\|ItemLocation\|null $autoReshuffleFrom = null, ?callable $autoReshuffleCallback = null,)` | `$name` may end with `*` or `%` as a wildcard; `$randomPick` reshuffles on pick; `$autoReshuffleFrom` = location to rebuild from; callback called after an automatic reshuffle (arguments not specified). |
| properties | `public string\|int\|null $autoReshuffleFrom;` `public ?\Closure $autoReshuffleCallback;` | |
| `getDefaults` | `public static function getDefaults(bool $reshuffleDiscardToDeck = true): array` | The four usual locations: deck, discard, table, hand. |

`class Location` (properties `public array $locations; public bool $filter;`)

| Method | Signature | Meaning |
|---|---|---|
| `from` | `public static function from(array\|string\|int\|Location $location, string\|int\|null ...$locations): self` | Concrete location from one or more parts. |
| `filter` | `public static function filter(array\|string\|int\|Location $location, string\|int\|array\|null ...$locations): self` | Read-only location filter. |

`abstract class Bga\GameFramework\Components\ItemManagerFactory`

```php
public function createItemManager(
    string $className,
    ?callable $classNameResolver = null,
    array $locations = [],
    ?callable $dbUpdateCallback = null,
    ?callable $countChangeCallback = null,
): \Bga\GameFramework\Components\ItemManager\ItemManager
```

Callback shapes from the doc comment: `$classNameResolver`: `callable(array<string, mixed>|null): class-string<T>|null`. `$dbUpdateCallback`: `callable(string, array<int|string, array<string, mixed>>, string): void` (table name, updated DB lines keyed by item id, `'INSERT'` or `'UPDATE'`). `$countChangeCallback`: `callable(string, array<string, array{location: array<int, string|int|null>, count: int}>): void` (table name, changes **keyed by encoded location**, each with `location` parts and `count`).

`class ItemManager` (generic over the item class `T`). `Loc` = `Location|array|string|int`; `Collection` = `\Bga\GameFramework\Helpers\Collection`.

| Method | Signature | Meaning |
|---|---|---|
| constructor | `public function __construct(private string $className, ?callable $classNameResolver = null, ?callable $dbUpdateCallback = null, ?callable $countChangeCallback = null,)` | Direct construction (no `$locations` parameter). |
| `initDb` | `public function initDb(): void` | Create the DB table; call at the start of `setupNewGame`. |
| `addLocation` | `public function addLocation(ItemLocation $location): void` | Register a location. |
| `addLocations` | `public function addLocations(array $locations): void` | Register several. |
| `getLocationByName` | `public function getLocationByName(string\|int $locationName): ?ItemLocation` | Registered location (wildcards included) or null. |
| `createItems` | `public function createItems(array $itemsTypes): void` | Create new items in the DB. |
| `pickItem` | `public function pickItem(Loc $from, Loc $to): ?object` | Pick one item into another location; null if none. |
| `pickItems` | `public function pickItems(int $number, Loc $from, Loc $to): Collection` | Pick several. |
| `moveItem` | `public function moveItem(object\|int $itemOrItemId, Loc $to, ?int $order = null): void` | Move one item. |
| `moveItems` | `public function moveItems(array\|Collection $itemsOrItemIds, Loc $to, bool $prepend = false): void` | Move several. |
| `moveAllItemsInLocation` | `public function moveAllItemsInLocation(Location\|array\|string\|int\|null $from, Loc $to): void` | Move everything from one location to another. |
| `setItemOrder` | `public function setItemOrder(object\|int $itemOrItemId, int $order): void` | Set an item's order within its location. |
| `getMaxOrderInLocation` | `public function getMaxOrderInLocation(Loc $location): int` | Highest order value in use. |
| `getItemById` | `public function getItemById(int $id): ?object` | Item or null. |
| `getItemsByIds` | `public function getItemsByIds(array $ids, ?string $sortByField = null, bool $reversed = false): Collection` | Items by ids. |
| `getItemsInLocation` | `public function getItemsInLocation(Loc $location, bool $reversed = false, ?int $limit = null, ?string $sortByField = null): Collection` | Items in a location; null in a non-trailing part is a wildcard. |
| `countItemsInLocation` | `public function countItemsInLocation(Loc $location): int` | Count; same wildcard rule. |
| `getAllItems` | `public function getAllItems(?int $limit = null): Collection` | All items keyed by id. |
| `getItemOnTop` | `public function getItemOnTop(Loc $location): ?object` | Top item or null. |
| `getItemsOnTop` | `public function getItemsOnTop(int $number, Loc $location): Collection` | Top items. |
| `getItemsByFieldName` | `public function getItemsByFieldName(string $fieldName, mixed $values, ?int $limit = null, ?string $sortByField = null, bool $reversed = false): Collection` | Items whose field matches a value or one of several. |
| `getItemsByFieldNames` | `public function getItemsByFieldNames(array $filters, ?int $limit = null, ?string $sortByField = null, bool $reversed = false): Collection` | AND of several filters (`array<string, mixed>` or list of `[name, values]`). |
| `getItemsByField` | `public function getItemsByField(ItemField $field, mixed $values, ?int $limit = null, ?string $sortByField = null, bool $reversed = false): Collection` | `ItemField` variant. |
| `getItemsByFields` | `public function getItemsByFields(array $filters, ?int $limit = null, ?string $sortByField = null, bool $reversed = false): Collection` | List of `[ItemField, values]`. |
| `getItemFromDb` | `public function getItemFromDb(?array $dbItem): ?object` | DB row to item object. |
| `updateItem` | `public function updateItem(object $item, array\|string\|null $fields = null): void` | Persist the object's fields (all if null). |
| `updateItems` | `public function updateItems(array\|Collection $items, array\|string\|null $fields = null): void` | Same for several. |
| `updateAllItems` | `public function updateAllItems(string $fieldName, mixed $value): void` | Set a field on all items. |
| `shuffle` | `public function shuffle(Loc $location): void` | Shuffle the order in a location. |
| `changeIds` | `public function changeIds(array\|Collection $itemsOrItemIds): array` | New ids (for items that become hidden again); returns `old id => new id`. |
| `changeIdsForLocation` | `public function changeIdsForLocation(Loc $location): void` | Same for a whole location. |
| `upgradeTableDbAddColumns` | `public function upgradeTableDbAddColumns(array $fieldNames)` | Add columns for fields added to the item class after creation. |

`final class Bga\GameFramework\Components\DeckFactory`: `public function createDeck(string $tableName): Deck`.

## A15. `Helpers\Collection`, `Helpers\Json`

`class Bga\GameFramework\Helpers\Collection extends \ArrayObject` (generic `Collection<T>`, keys `int|string`).

| Method | Signature | Meaning |
|---|---|---|
| constructor | `public function __construct(array\|object $array = [], int $flags = 0, string $iteratorClass = \ArrayIterator::class)` | From an array or object. |
| `keys` | `public function keys(): array` | The keys. |
| `values` | `public function values(): array` | Values without their keys. |
| `all` | `public function all(): array` | Native array, keys preserved. |
| `isEmpty` | `public function isEmpty(): bool` | No items. |
| `first` | `public function first(): mixed` | First value in insertion order, or null. |
| `last` | `public function last(): mixed` | Last value, or null. |
| `random` | `public function random(): mixed` | Random value, or null. |
| `has` | `public function has(int\|string $key): bool` | Key present. |
| `contains` | `public function contains(mixed $t): bool` | Object present. |
| `add` | `public function add(mixed $obj, ?int $id = null): Collection` | **New** collection with the object stored under its id (replaces an existing key). |
| `merge` | `public function merge(Collection $arr): Collection` | New collection: this one plus the keys of `$arr` not already present. |
| `diff` | `public function diff(Collection $remove, ?callable $compareFn = null): Collection` | New collection without the values found in `$remove`. |
| `pluck` | `public function pluck(string $property): Collection` | One property (or array key, or getter suffix) of each item. |
| `find` | `public function find(callable $fn): mixed` | First value matching `fn(value[, key])`, or null. |
| `findKey` | `public function findKey(callable $fn): int\|string\|null` | Key of the first match, or null. |
| `count` | `public function count(?callable $fn = null): int` | Count all, or those matching. |
| `some` | `public function some(callable $fn): bool` | At least one matches. |
| `every` | `public function every(callable $fn): bool` | All match. |
| `map` | `public function map(callable $func): Collection` | Transform each value. |
| `reduce` | `public function reduce(callable $func, mixed $init): mixed` | Reduce with `fn(accumulator, value)`. |
| `filter` | `public function filter(callable $func): Collection` | Keep matching values. |
| `slice` | `public function slice(int $offset, ?int $length = null): Collection` | Key-preserving slice. |
| `take` | `public function take(int $n): Collection` | First N items. |
| `sort` | `public function sort(callable $callback): Collection` | Sorted with a `uasort`-style comparator, keys preserved. |
| `where` | `public function where(string $field, mixed $value, bool $strict = true): Collection` | Items whose field matches; array = allowed set; string with `%` = SQL-like pattern. |
| `countWhere` | `public function countWhere(string $field, mixed $value, bool $strict = true): int` | Count of the same match. |
| `whereNot` | `public function whereNot(string $field, mixed $value, bool $strict = true): Collection` | Items whose field does not match. |
| `whereNull` | `public function whereNull(string $field): Collection` | Items whose field is null. |
| `sortBy` | `public function sortBy(string $field, string $asc = 'ASC'): Collection` | Sorted by a field; `'ASC'` or `'DESC'`. |
| `groupBy` | `public function groupBy(string\|callable $criteria): Collection` | Collection of collections grouped by field or callback; original keys kept. |
| `update` | `public function update(string $field, mixed $value): Collection` | New collection of **cloned** items with the field set (setter `set<Field>()` if present, else public property). |

All transforming methods return a new collection.

`final class Bga\GameFramework\Helpers\Json`

| Method | Signature | Meaning |
|---|---|---|
| `decode` | `public static function decode(string $json_obj, ?string $class = null): mixed` | Decode stored JSON; associative arrays come back as such; `$class` maps to a class. |
| `encode` | `public static function encode(mixed $obj): string` | Encode; flags associative arrays so `decode` restores them. |

## A16. `GameResult`

Namespace `Bga\GameFramework\GameResult`.

`class GameResult` (factory methods, each returns a `GameResult`):

| Method | Signature | Meaning |
|---|---|---|
| `individualRanking` | `public static function individualRanking(?array $players = null, bool $reverseScore = false, bool $reverseScoreAux = false,)` | Each player ranked separately. `$players`: `Player` objects or ids. `$reverseScore`: "whether negative scores should be rewarded". `$reverseScoreAux`: reverse the tie-breaker ordering. |
| `solo` | `public static function solo(Player\|int\|null $player = null, int $score = 0, bool $win = true,)` | Solo result (handled as a cooperative result). `$score` is display only; `$win` decides the outcome. Null finds the only player. |
| `coop` | `public static function coop(?array $players = null, int $score = 0, bool $win = true,)` | One team with all players. `$score` is display only; `$win` decides. Null uses all players. |

`class Player`

| Member | Signature |
|---|---|
| constructor | `public function __construct(public int $id, public string $name, public string $color = '000000', public ?int $score = null, public ?int $scoreAux = null,)` |
| `fromPlayerDb` | `public static function fromPlayerDb(array $playerDb): self` |
| `fromPlayersDb` | `public static function fromPlayersDb(array $playersDb): array` (returns `Player[]`) |

The three methods have no doc comment beyond their return types.

## A17. Deck (deprecated component)

`abstract class Bga\GameFramework\Components\Deck extends \Deck` (the global `\Deck` is an empty deprecated class). Properties: `public bool $autoreshuffle = false;` `public ?array $autoreshuffle_trigger = null;` (`array{obj: object, method: string}`), `public array $autoreshuffle_custom = [];` (deck name => discard name).

| Method | Signature | Meaning |
|---|---|---|
| `init` | `function init(string $table)` | Set the DB table name; must precede every other call. |
| `createCards` | `function createCards(array $cards, string $location = 'deck', ?int $location_arg = null)` | Create cards from card types (`type`, `type_arg`, `nbr`); not during the game. |
| `getExtremePosition` | `function getExtremePosition(bool $getMax , string $location): int` | Position of the top or bottom card. |
| `shuffle` | `function shuffle(string $location)` | Shuffle a location. |
| `pickCard` | `function pickCard(string $location, int $player_id): ?array` | Top card to the player; null if none. |
| `pickCards` | `function pickCards(int $nbr, string $location, int $player_id): ?array` | Several; null if none. |
| `pickCardForLocation` | `function pickCardForLocation(string $from_location, string $to_location, int $location_arg=0 ): ?array` | Top card to a location. |
| `pickCardsForLocation` | `function pickCardsForLocation(int $nbr, string $from_location, string $to_location, int $location_arg=0, bool $no_deck_reform=false ): ?array` | Several to a location. |
| `getCardOnTop` | `function getCardOnTop(string $location): ?array` | Top card. |
| `getCardsOnTop` | `function getCardsOnTop(int $nbr, string $location): ?array` | Top cards. |
| `moveCard` | `function moveCard(int $card_id, string $location, int $location_arg=0): void` | Move one card. |
| `moveCards` | `function moveCards(array $cards, string $location, int $location_arg=0): void` | Move several. |
| `insertCard` | `function insertCard(int $card_id, string $location, int $location_arg ): void` | Insert at a position, shifting later cards. |
| `insertCardOnExtremePosition` | `function insertCardOnExtremePosition(int $card_id, string $location, bool $bOnTop): void` | Put on top or bottom (higher number = top). |
| `moveAllCardsInLocation` | `function moveAllCardsInLocation(?string $from_location, ?string $to_location, ?int $from_location_arg=null, int $to_location_arg=0 ): void` | Move all; location arg is reset. |
| `moveAllCardsInLocationKeepOrder` | `function moveAllCardsInLocationKeepOrder(string $from_location, string $to_location): void` | Move all, keep location arg. |
| `getCardsInLocation` | `function getCardsInLocation(string\|array $location, ?int $location_arg = null, ?string $order_by = null ): array` | Cards in a location; with `order_by` the result is not indexed by id. |
| `getPlayerHand` | `function getPlayerHand(int $player_id): array` | Alias of `getCardsInLocation("hand", $player_id)`. |
| `getCard` | `function getCard(int $card_id ): ?array` | One card. |
| `getCards` | `function getCards(array $cards_array ): array` | Several cards. |
| `getCardsFromLocation` | `function getCardsFromLocation(array $cards_array, string $location, ?int $location_arg = null ): array` | Like `getCards` but throws if the cards are not in that location. |
| `getCardsOfType` | `function getCardsOfType(mixed $type, ?int $type_arg=null ): array` | Cards of a type. |
| `getCardsOfTypeInLocation` | `function getCardsOfTypeInLocation(mixed $type, ?int $type_arg, string $location, ?int $location_arg = null ): array` | Cards of a type in a location. |
| `playCard` | `function playCard(int $card_id): void` | Move a card to the discard pile. |
| `countCardInLocation` | `function countCardInLocation(string $location, ?int $location_arg=null): int\|string` | Number of cards in a location. |
| `countCardsInLocation` | `function countCardsInLocation(string $location, ?int $location_arg=null): int\|string` | Same (plural spelling also declared). |
| `countCardsInLocations` | `function countCardsInLocations(): array` | `location => count`. |
| `countCardsByLocationArgs` | `function countCardsByLocationArgs(string $location): array` | `location_arg => count`. |

## A18. Legacy `states.inc.php` builder and state descriptor

`final class Bga\GameFramework\GameStateBuilder` (used as `[id] => GameStateBuilder::create()->...->build()`).

| Method | Signature | Meaning |
|---|---|---|
| `create` | `public static function create(): self` | New builder. |
| `gameSetup` | `public static function gameSetup(int\|string $nextStateId = 2): self` | The setup state (id 1); auto-created with a transition to state 2 if absent. |
| `endScore` | `public static function endScore(): self` | Common end-score state (usually id 98); the game must define `stEndScore` ending with `$this->gamestate->nextState();`. |
| `gameEnd` | `public static function gameEnd(): self` | The end state (id 99); auto-created if absent. |
| `name` | `public function name(string $name): self` | State name. |
| `type` | `public function type(StateType $type): self` | State type. |
| `description` | `public function description(string $description): self` | Text for inactive players. |
| `descriptionMyTurn` | `public function descriptionMyTurn(string $descriptionMyTurn): self` | Text for active players. |
| `action` | `public function action(string $action): self` | PHP function called on entering (usually `st...`). |
| `args` | `public function args(string $args): self` | PHP function returning the args (usually `arg...`). |
| `possibleActions` | `public function possibleActions(array $possibleActions): self` | Possible actions (usually `act...`). |
| `transitions` | `public function transitions(array $transitions): self` | `name => target state`. |
| `updateGameProgression` | `public function updateGameProgression(bool $update): self` | Recompute progression on entry. |
| `initialPrivate` | `public function initialPrivate(int $initial): self` | Initial private state of a multi-active state. |
| `build` | `public function build(): GameState` | Export the state. |

`abstract class Bga\GameFramework\GameState` (the **descriptor** returned by `getCurrentMainState()` / `getCurrentState()`; not the state-class base): properties `?string $name`, `?StateType $type`, `?string $description`, `?string $descriptionMyTurn`, `?string $action`, `?string $args`, `?array $possibleActions`, `?array $transitions`, `?bool $updateGameProgression`, `?int $initialPrivate`; method `public function toArray(): array` (undocumented).

## A19. Global functions and legacy global classes

| Function | Signature | Meaning |
|---|---|---|
| `clienttranslate` | `function clienttranslate(string $text): string` | Returns the string unchanged; marks it for translation on the client. No HTML in the argument. |
| `totranslate` | `function totranslate(string $text): string` | **Deprecated**: JSON options/stats need no marker. |
| `bga_rand` | `function bga_rand(int $min, int $max): int` | undocumented |

Legacy global classes: `APP_Template` (`begin_block(string $template_name, string $block_name)`, `begin_subblock(...)`, `insert_block(string $block_name, array $tpl = [])`, `insert_subblock(...)`, all documented "TBD"); `game_view` (`abstract build_page($viewArgs)`, `abstract getGameName()`, `raw(string $string): array`, `getCurrentPlayerId(): int`, deprecated `_()`; properties `$game`, `$page`, `$tpl`); `APP_GameAction` (`__default()`, `setAjaxMode(): void`, `ajaxResponse(): void`, `getArg(string $argName, int $argType, bool $bMandatory = false, mixed $default = null, array $argTypeDetails = [], bool $bCanFail = false): mixed`, `isArg($argName): bool`, `getCurrentPlayerId(): int`; properties `$game`, `$view`, `$viewArgs`).

---

# Part B: JavaScript / TypeScript (`bga-framework.d.ts`)

## B1. Globals and helper functions

| Global | Declaration | Meaning |
|---|---|---|
| `_` | `declare function _(str: string): string;` | Returns the translated sentence. |
| `$` | `declare const $: Dojo['byId'];` | Alias of `dojo.byId`: element passthrough or lookup by id (null if no match). |
| `getLibUrl` | `declare function getLibUrl(name: BgaLibraryName, version: string): string;` | URL of a versioned BGA lib (`1.x` or a fixed `1.0.0`). |
| `importEsmLib` | `declare function importEsmLib(name: BgaLibraryName, version: string): Promise<any>;` | Load a versioned ESM lib. |
| `importDojoLibs` | `declare function importDojoLibs(names: string[]): Promise<any[]>;` | Load Dojo (UMD) libs, e.g. `["ebg/counter", "ebg/stock"]`. |
| `define` | `declare const define: Function;` | undocumented |
| `ebg` | `{ core: { gamegui: any }, counter: { new (): Counter }, popindialog: { new (): PopinDialog } }` | undocumented |
| `dojo` | `declare const dojo: Dojo;` | See B16. |
| `gameui` | `declare const gameui: GameGui;` | undocumented |
| `g_replayFrom` | `declare const g_replayFrom: number \| undefined;` | Replay move number in a live "replay from this move"; test with `typeof g_replayFrom != 'undefined'`. |
| `g_archive_mode` | `declare const g_archive_mode: boolean;` | True in archive mode (the game has ended). |
| `g_tutorialwritten` | `declare const g_tutorialwritten: Object \| undefined;` | Object in tutorial mode, otherwise undefined. |
| `g_gamethemeurl` | `declare const g_gamethemeurl: string;` | **Deprecated**: use `this.bga.images.getImgUrl()`. |

`type BgaLibraryName = 'bga-animations' | 'bga-autofit' | 'bga-cards' | 'bga-dice' | 'bga-jump-to' | 'bga-score-sheet' | 'bga-zoom';`
`type ElementOrId = Element | string;`

Only `g_gamethemeurl` carries a deprecation tag; the three replay/archive/tutorial globals do not.

## B2. Data types

```ts
interface Gamestate {
    active_player?: string;
    args: any;
    id: string;
    name: string;
    type: string;
    description?: string;
    descriptionmyturn?: string;
    private_state?: Gamestate;
}

interface Gamedatas<P extends Player = Player> {
  gamestate: Gamestate;
  gamestates: { [gamestateId: number]: Gamestate };
  playerorder: number[];
  players: { [playerId: number]: P };
}

interface Player {
  beginner: boolean;
  color: string;
  eliminated: number;
  id: string | number;
  is_ai: string;
  name: string;
  score: string;
  zombie: number;
}

declare interface Notif<T = any> {
  type: string;        // notification type, as passed by PHP
  log: string;         // log string
  args: T;             // notification args
  bIsTableMsg: boolean; // true for a notification sent to all
  move_id: number;
  time: number;        // UNIX GMT timestamp
  uid: number;         // unique id of the notification
}

interface SetCounterArgs { name: string; value: number; oldValue: number; inc: number; absInc: number; }
interface SetPlayerCounterArgs extends SetCounterArgs { playerId: number; }
interface SetTableCounterArgs extends SetCounterArgs {}
```

Note `Player.id` is `string | number` and `Player.score` is a `string`: convert before arithmetic.

## B3. The `Bga` object

```ts
interface Bga<P extends Player = Player, G extends Gamedatas<P> = Gamedatas<P>> {
  gameui: GameGui<P, G>;
  display3D: Display3D;
  statusBar: StatusBar;
  images: Images;
  sounds: Sounds;
  tableOptions: TableOptions;
  userPreferences: UserPreferences;
  players: Players<P>;
  actions: Actions;
  notifications: Notifications;
  gameArea: GameArea;
  playerPanels: PlayerPanels;
  dialogs: Dialogs;
  states: States;
}
```

Fourteen members; nothing else is declared on `Bga`.

## B4. `statusBar`

| Method | Signature | Meaning |
|---|---|---|
| `setTitle` | `setTitle(title: string, args?: any): void;` | Set the status-bar title; styles `${you}`, `${actplayer}` and any variable from `args`. |
| `addActionButton` | `addActionButton(label: string, callback: Function, params?: AddActionButtonParams): HTMLButtonElement;` | Add a button; returns its DOM element. |
| `removeActionButtons` | `removeActionButtons(): void;` | Remove all status-bar buttons. |

```ts
interface AddActionButtonParams {
  color?: 'primary' | 'secondary' | 'alert';
  id?: string;
  classes?: string | string[];
  destination?: HTMLElement;
  title?: string;
  disabled?: boolean;
  tooltip?: string;
  confirm?: string | (() => string | undefined | null);
  autoclick?: boolean | { abortSignal?: AbortSignal, pausable?: boolean };
}
```

Defaults per the doc comment: `{ color: 'primary', id: null, classes: '', destination: document.getElementById('generalactions'), title: undefined, disabled: false, tooltip: undefined, confirm: undefined, autoclick: false }`. `destination` is typed as an element (not an id string).

## B5. `actions`

| Method | Signature | Meaning |
|---|---|---|
| `performAction` | `performAction(action: string, args?: any, params?: PerformActionParams): Promise<any>;` | Ajax call for a game action. Returns the promise of the call, "or undefined if there is no call" (blocked by the checks). |
| `checkAction` | `checkAction(action: string, nomessage?: boolean): boolean;` | False (with a message unless `nomessage`) if the interface is locked or the player is not active; false with an unconditional error if the action is not possible in the state. |
| `checkPossibleActions` | `checkPossibleActions(action: string): boolean;` | Only checks the action is possible in the state; ignores activity and interface lock. |

```ts
interface PerformActionParams {
  lock?: boolean;
  checkAction?: boolean;
  checkPossibleActions?: boolean;
  ignoreDefaultErrorHandler?: boolean;
}
```

Defaults per the doc comment: `{ lock: true, checkAction: true, checkPossibleActions: false, ignoreDefaultErrorHandler: false }`.

## B6. `notifications` and `GameNotifQueue`

`declare class Notifications`: one method.

```ts
setupPromiseNotifications(params?: {
  prefix?: string;
  minDuration?: number;
  minDurationNoText?: number;
  handlers?: Object[];
  logger?: Function;
  ignoreNotifications?: string[];
  onStart?: (notifName: string, msg: string, args: any) => any;
  onEnd?: (notifName: string, msg: string, args: any) => any;
}): void;
```

Meaning: detects functions starting with `notif_` on the game object and subscribes them. Registered notifications are synchronous with a minimum duration (while animations are active: 500 ms with text, 1 ms without). A handler returning a Promise ends when the promise **and** the minimum duration are over, and must resolve instantly when animations are inactive. Documented defaults: `{ prefix: 'notif_', minDuration: 500, minDurationNoText: 1, logger: null, ignoreNotifications: [], onStart: undefined, onEnd: undefined }` (no default is given for `handlers`).

`declare class GameNotifQueue` (declared as a class; the stub does **not** declare a property of this type on `GameGui` or `Bga`):

| Member | Signature | Meaning |
|---|---|---|
| `next_log_id` | `next_log_id: number;` | undocumented |
| `setSynchronous` | `setSynchronous(notif_type: string, duration?: number): void;` | Make a notification type synchronous. With `duration` (ms) a timer is used; without it the handler **must** call `setSynchronousDuration`. |
| `setSynchronousDuration` | `setSynchronousDuration(duration: number): void;` | Set the wait (ms) from inside the handler. |
| `setIgnoreNotificationCheck` | `setIgnoreNotificationCheck(notif_type: string, predicate: (notif: object) => boolean): void;` | The notification is ignored (not dispatched) when the predicate returns **true**. Cannot be used for synchronous unbound notifications. |

## B7. `states`

```ts
interface StateClass<TArgs> {
  onEnteringState?(args: TArgs, isCurrentPlayerActive: boolean): void;
  onLeavingState?(args: TArgs, isCurrentPlayerActive: boolean): void;
  onPlayerActivationChange?(args: TArgs, isCurrentPlayerActive: boolean): void;
  args?: TArgs;
}
```

A state-class instance therefore receives the state args directly as the first hook parameter (type `TArgs`, no `{ args: ... }` wrapper) and also has an `args` property that the framework fills.

| Member | Signature | Meaning |
|---|---|---|
| `logger` | `logger: Function \| null;` | Set to log entering/leaving states, e.g. `this.bga.states.logger = console.log;`. |
| `register` | `register(stateIdOrName: string\|number, stateClass: StateClass<any>): void;` | Associate a state-class **instance** with a state name or id. |
| `getStateClass` | `getStateClass(stateName: string): StateClass<any>;` | Instance by state name. |
| `getCurrentMainStateName` | `getCurrentMainStateName(): string;` | Main state name (ignores private states). |
| `getCurrentPlayerStateName` | `getCurrentPlayerStateName(): string;` | Player's state name (private state if any). |
| `getCurrentMainStateClass` | `getCurrentMainStateClass(): StateClass<any>;` | Instance of the main state. |
| `getCurrentPlayerStateClass` | `getCurrentPlayerStateClass(): StateClass<any>;` | Instance of the player's state. |
| `getStateClasses` | `getStateClasses(): StateClass<any>[];` | All registered instances. |
| `setClientState` | `setClientState(stateName: string, args: Object): void;` | Enter a client state (override of the server state without server interaction). |
| `restoreServerGameState` | `restoreServerGameState(): void;` | Return to the server state. |
| `isOnClientState` | `isOnClientState(): boolean;` | Is the current state a client state. |

## B8. `players`

`declare class Players<P extends Player = Player>`

| Method | Signature | Meaning |
|---|---|---|
| `getCurrentPlayerId` | `getCurrentPlayerId(): number;` | Id of the viewer (may be a spectator). |
| `getCurrentPlayerNo` | `getCurrentPlayerNo(): number \| null;` | Viewer's player number. |
| `getCurrentPlayer` | `getCurrentPlayer(): P \| undefined;` | Viewer's entry in `gamedatas.players`; undefined for a spectator. |
| `isCurrentPlayerSpectator` | `isCurrentPlayerSpectator(): boolean;` | Viewer is a spectator. |
| `isCurrentPlayerActive` | `isCurrentPlayerActive(): boolean;` | Viewer is active. |
| `isPlayerActive` | `isPlayerActive(player_id: number): boolean;` | That player is active. |
| `getActivePlayerId` | `getActivePlayerId(): number \| null;` | Active player id, or null outside an `ACTIVE_PLAYER` state. |
| `getActivePlayerNo` | `getActivePlayerNo(): number \| null;` | Same as a player number. |
| `getActivePlayer` | `getActivePlayer(): P \| null;` | Active player data, or null. |
| `getActivePlayerIds` | `getActivePlayerIds(): number[];` | Ids of all active players. |
| `getPlayerById` | `getPlayerById(playerId: number) : P \| undefined;` | Entry of `gamedatas.players`; undefined if not at the table. |
| `getPlayerByNo` | `getPlayerByNo(playerNo: number) : P \| undefined;` | Same, by number. |
| `getPlayer` | `getPlayer(playerId: number) : P \| undefined;` | **Deprecated**: use `getPlayerById`. |
| `getFormattedPlayerName` | `getFormattedPlayerName(playerId: number, params?: { replaceByYou?: boolean; }): string;` | HTML of the coloured name; `replaceByYou: true` writes "You". |
| `getPlayerAvatarUrl` | `getPlayerAvatarUrl(playerId: number, size?: number): string;` | Avatar URL; size 32, 50, 92 or 184 (default); id 0 = default avatar. |
| `getPlayerNoById` | `getPlayerNoById(playerId: number): number \| null;` | Number by id; null if not a player at this table. |
| `getPlayerIdByNo` | `getPlayerIdByNo(playerNo: number): number;` | Id by number. |

## B9. `playerPanels`, `gameArea`

`declare class PlayerPanels`

| Method | Signature | Meaning |
|---|---|---|
| `getElement` | `getElement(playerId: number): HTMLDivElement;` | Div of the player panel for game-specific content. |
| `getElementByNo` | `getElementByNo(playerNo: number): HTMLDivElement;` | Same, by number. |
| `getScoreCounter` | `getScoreCounter(playerId: number): Counter;` | The player's score counter. |
| `getScoreCounterByNo` | `getScoreCounterByNo(playerNo: number): Counter;` | Same, by number. |
| `addAutomataPlayerPanel` | `addAutomataPlayerPanel(id: number, name: string, params: { color?: string; iconClass?: string; score?: number; }): void;` | Panel for an automata; 0 or a negative id recommended. `color` default black; `iconClass` sets a 32x32 background image; `score` default undefined. |

`declare class GameArea`

| Method | Signature | Meaning |
|---|---|---|
| `getElement` | `getElement(): HTMLDivElement;` | The game area div. |
| `addLastTurnBanner` | `addLastTurnBanner(message?: string, args?: any): void;` | Last-turn banner; default text "This is the last turn!". |
| `removeLastTurnBanner` | `removeLastTurnBanner(): void;` | Remove it. |
| `addWinConditionBanner` | `addWinConditionBanner(message: string, args?: any): void;` | Banner naming the win condition reached (`message` is required). |

## B10. `dialogs`, `PopinDialog`

`declare class Dialogs`

| Method | Signature | Meaning |
|---|---|---|
| `showMessage` | `showMessage(msg: string, type: 'info' \| 'error' \| 'only_to_log'): void;` | Temporary message at the top: info (white), error (red, also logged), only_to_log (log only). |
| `showMoveUnauthorized` | `showMoveUnauthorized(): void;` | Predefined "move unauthorized now" error. |
| `generic` | `generic(title: string, content: string, params?: GenericDialogParams): Promise<void>;` | Dialog with custom HTML; resolves when hidden or destroyed. |
| `info` | `info(text: string, title: string): Promise<void>;` | Information popin; resolves when the user clicks Ok. |
| `confirmation` | `confirmation(text: string): Promise<boolean>;` | Confirmation dialog; resolves with the user's choice. |
| `multipleChoice` | `multipleChoice(text: string, choices: { [value: number]: string }): Promise<string \| null>;` | Small choice list given as `value => text`; resolves with the **key** of the selected choice, or null if closed. |

```ts
interface GenericDialogParams {
  id?: string;                 // auto-generated if omitted
  beforeShow?: (dialog: PopinDialog) => void;
  maxWidth?: number;           // px
  hideCloseIcon?: boolean;     // default false
  closeOnOverlayClick?: boolean; // default true; always false when hideCloseIcon is true
}
```

`declare class PopinDialog` (`new ebg.popindialog()`): `create(id: string): void;` `destroy(): void;` `replaceCloseCallback(callback: Function): void;` `hideCloseIcon(): void;` `setTitle(title: string): void;` `setMaxWidth(maxwidth: number): void;` `setContent(html: string): void;` `show(): void;` `hide(): void;`

## B11. `images`, `sounds`

`declare class Images`

| Method | Signature | Meaning |
|---|---|---|
| `dontPreloadImage` | `dontPreloadImage(image: string): void;` | Do not preload one image of the img root. |
| `dontPreloadImages` | `dontPreloadImages(images: string[]): void;` | Same for several. |
| `preloadImage` | `preloadImage(image: string): void;` | Preload one image of the img directory. |
| `preloadImages` | `preloadImages(images: string[]): void;` | Same for several. |
| `getImgUrl` | `getImgUrl(filename?: string): string;` | Img root URL, or the URL of the given file. |

`declare class Sounds`

| Method | Signature | Meaning |
|---|---|---|
| `play` | `play(id: string): void;` | Play by id (or file name without extension for sounds in the `sounds` folder). |
| `preloadSounds` | `preloadSounds(sounds: string[]): void;` | Preload sounds (names without extension). |
| `dontPreloadSounds` | `dontPreloadSounds(sounds: string[]): void;` | Do not preload them. |
| `load` | `load(id: string, fileName: string): void;` | **Deprecated**: load a sound from the img folder; move sounds to the `sounds` folder instead. |

## B12. `userPreferences`, `tableOptions`

`declare class UserPreferences`

| Member | Signature | Meaning |
|---|---|---|
| `onChange` | `onChange?: (prefId: number, value: number) => void;` | Assignable callback. |
| `get` | `get(prefId: number): number;` | Value of a game-specific preference. |
| `set` | `set(prefId: number, value: number): void;` | Change it programmatically. |
| `toggleVisibility` | `toggleVisibility(prefId: number, visible?: boolean): void;` | Hide or show a preference. |

`declare class TableOptions`

| Method | Signature | Meaning |
|---|---|---|
| `get` | `get(optionId: number): number;` | Value of a table option (id from gameoptions). |
| `isTurnBased` | `isTurnBased(): boolean;` | Turn-based table. |
| `isRealTime` | `isRealTime(): boolean;` | Real-time table. |
| `getGameVersion` | `getGameVersion(): number;` | Game version when the page was loaded. |
| `getGameLanguage` | `getGameLanguage(): number \| null;` | Language index from gameinfos, or null. |

## B13. `display3D`

`declare class Display3D`

| Method | Signature | Meaning |
|---|---|---|
| `init3d` | `init3d(settings?: Display3DInitSettings): void;` | Initialise the 3D mode. |
| `setElements` | `setElements(elements: HTMLElement[]): void;` | Replace the transformed elements. |
| `addElements` | `addElements(elements: HTMLElement[]): void;` | Add transformed elements. |
| `change3d` | `change3d(xaxis: number, xpos: number, ypos: number, zaxis: number, scale: number): void;` | Relative change of X rotation, X position, Y position, Z rotation, zoom. |
| `resetView` | `resetView(): void;` | Back to neutral, within bounds. |
| `rotate` | `rotate(x: number, y: number): void;` | Relative rotation (`x` = X axis, `y` = Z axis). |
| `slide` | `slide(x: number, y: number): void;` | Relative translation. |
| `zoom` | `zoom(inc: number): void;` | Relative zoom. |
| `setZoom` | `setZoom(value: number): void;` | Absolute zoom. |
| `setDraggable` | `setDraggable(enabled?: boolean \| number \| Display3DDraggableSettings, settings?: number \| Display3DDraggableSettings): void;` | Right-button rotation and middle-button slide dragging. |
| `setZoomByWheel` | `setZoomByWheel(enabled?: boolean \| number \| Display3DZoomByWheelSettings, settings?: number \| Display3DZoomByWheelSettings): void;` | Mouse-wheel zoom. |
| limit setters | `setMinXAxis`, `setMaxXAxis`, `setMinZAxis`, `setMaxZAxis`, `setMinXPos`, `setMaxXPos`, `setMinYPos`, `setMaxYPos`, `setMinZoom`, `setMaxZoom`, each `(value?: number \| null): void;` | Set a bound, or clear it with null. |

```ts
interface Display3DInitSettings {
  elements?: HTMLElement[];
  showControls?: boolean;        // doc comment: default true
  view?: Display3DViewSettings;
  draggable?: boolean | number | Display3DDraggableSettings;
  zoomByWheel?: boolean | number | Display3DZoomByWheelSettings;
}
interface Display3DViewSettings {
  minXAxis?: number; maxXAxis?: number; minZAxis?: number; maxZAxis?: number;
  minXPos?: number; maxXPos?: number; minYPos?: number; maxYPos?: number;
  minZoom?: number; maxZoom?: number;
  xAxis?: number; zAxis?: number; xPos?: number; yPos?: number; zoom?: number;
}
interface Display3DDraggableSettings { enabled?: boolean; multiplier?: number; rotationMultiplier?: number; slideMultiplier?: number; }
interface Display3DZoomByWheelSettings { enabled?: boolean; multiplier?: number; zoomMultiplier?: number; }
```

Doc-comment defaults: `rotationMultiplier` 0.1, `slideMultiplier` 1, wheel `multiplier` / `zoomMultiplier` 0.1, `enabled` true.

## B14. `gameui` (`GameGui`)

`declare class GameGui<P extends Player = Player, G extends Gamedatas<P> = Gamedatas<P>>`

### Properties

| Property | Declaration | Meaning |
|---|---|---|
| `bRealtime` | `bRealtime: boolean;` | True for a real-time game. |
| `gamedatas` | `gamedatas: G;` | Initial data from game start or refresh. |
| `player_id` | `player_id: number;` | Id of the viewer (may be a spectator). |
| `bga` | `bga: Bga<P, G>;` | The `Bga` object. |
| `statusBar` | `statusBar: StatusBar;` | undocumented |
| `sounds` | `sounds: Sounds;` | undocumented |
| `instantaneousMode` | `instantaneousMode: boolean;` | **Deprecated**: use `this.bga.gameui.bgaAnimationsActive()`. |
| `isSpectator` | `isSpectator: boolean;` | **Deprecated**: use `this.bga.players.isCurrentPlayerSpectator()`. |
| `on_client_state` | `on_client_state: boolean;` | **Deprecated**: use `this.bga.states.isOnClientState()`. |
| `scoreCtrl` | `scoreCtrl: {[player_id: number]: Counter};` | **Deprecated**: use `this.bga.playerPanels.getScoreCounter`. |

### Callbacks (methods of the game)

| Method | Signature | Meaning |
|---|---|---|
| `setup` | `setup(gamedatas: G): void;` | Build the whole game GUI. |
| `onEnteringState` | `onEnteringState(stateName: string, args: { args: {[key: string]: any} \| null; }): void;` | Entering a state; PHP state args are at `args?.args`. In `MULTIPLE_ACTIVE_PLAYER` states the players are not active yet. |
| `onLeavingState` | `onLeavingState(stateName: string): void;` | Leaving a state. |
| `onUpdateActionButtons` | `onUpdateActionButtons(stateName: string, args: {[key: string]: any} \| null): void;` | Called when the active or multi-active player changes; `args` are the state args directly and can be null. In an `ACTIVE_PLAYER` state it runs before `onEnteringState`. |
| `onScreenWidthChange` | `onScreenWidthChange(): void;` | Overridable; called on window resize and at load. |
| `bgaFormatText` | `bgaFormatText(log: string, args: any): { log: string; args: any; };` | Hook to change the log/args before display (e.g. icons); must `return { log, args };`. |

### Current (non-deprecated) utilities

| Method | Signature | Meaning |
|---|---|---|
| `bgaAnimationsActive` | `bgaAnimationsActive(): boolean;` | Should animations play (false in instantaneous mode or when the tab is hidden). |
| `wait` | `wait(delay: number): Promise<any>;` | Promise resolved after `delay` ms; instantly if animations are inactive. |
| `bgaPlayDojoAnimation` | `bgaPlayDojoAnimation(anim: DojoAnimation): Promise<any>;` | Play a Dojo animation; promise resolved at its end. |
| `disableNextMoveSound` | `disableNextMoveSound(): void;` | Disable the standard move sound for this move; call in a notification handler. |
| `getBoundingClientRectIgnoreZoom` | `getBoundingClientRectIgnoreZoom(obj: ElementOrId): DOMRect;` | Bounding rect ignoring the autoscale zoom factor. |
| `format_string` | `format_string( string: string, args: {[key: string]: string}): string;` | Substitute variables in a string. |
| `placeOnObject` | `placeOnObject(mobile_obj: ElementOrId, target_obj: ElementOrId): void;` | Centre an element on another, immediately. |
| `placeOnObjectPos` | `placeOnObjectPos(mobile_obj: ElementOrId, target_obj: ElementOrId, target_x: number, target_y: number): void;` | Same with a pixel delta. |
| `attachToNewParent` | `attachToNewParent( mobile_obj: ElementOrId, new_parent: ElementOrId): HTMLElement;` | Re-parent keeping the screen position; the old node is invalid, a new one is returned. |
| `slideToObject` | `slideToObject(mobile_obj: ElementOrId, target_obj: ElementOrId, duration?: number, delay?: number): DojoAnimation;` | Animation sliding an element over another. |
| `slideToObjectPos` | `slideToObjectPos(mobile_obj: ElementOrId, target_obj: ElementOrId, target_x: number, target_y: number, duration?: number, delay?: number): DojoAnimation;` | Same, at given coordinates. |
| `slideTemporaryObject` | `slideTemporaryObject(mobile_obj_html: string, mobile_obj_parent: ElementOrId, from: ElementOrId, to: ElementOrId, duration?: number, delay?: number): DojoAnimation;` | Create a temporary object, slide it, destroy it. |
| `slideToObjectAndDestroy` | `slideToObjectAndDestroy(mobile_obj: ElementOrId, target_obj: ElementOrId, duration?: number, delay?: number): DojoAnimation;` | Slide an existing object, then destroy it. |
| `fadeOutAndDestroy` | `fadeOutAndDestroy(node: ElementOrId, duration?: number, delay?: number): DojoAnimation;` | Fade out, then destroy. |
| `rotateTo` | `rotateTo(node: ElementOrId, degree: number): DojoAnimation;` | Animated rotation, started instantly; the angle is stored (additive). |
| `rotateInstantTo` | `rotateInstantTo(node: ElementOrId, degree: number): void;` | Rotation without animation. |
| `addTooltip` | `addTooltip(nodeId: string, helpStringTranslated: string, actionStringTranslated: string, delay?: number): void;` | Text tooltip (help text, action text; `''` if unused); delay default 400 ms. |
| `addTooltipHtml` | `addTooltipHtml(nodeId: string, html: string, delay?: number): void;` | HTML tooltip. |
| `addTooltipToClass` | `addTooltipToClass(cssclass: string, helpStringTranslated: string, actionStringTranslated: string, delay?: number): void;` | Text tooltip for all elements of a class. |
| `addTooltipHtmlToClass` | `addTooltipHtmlToClass( cssclass: string, html: string, delay?: number): void;` | HTML tooltip for all elements of a class. |
| `removeTooltip` | `removeTooltip(nodeId: string): void;` | Remove a tooltip. |
| `displayScoring` | `displayScoring(anchor_id: string, color: string, score: number\|string, duration?: number, offset_x?: number, offset_y?: number): void;` | Show a score over an element. |
| `showBubble` | `showBubble(anchor_id: string, text: string, delay?: number, duration?: number, custom_class?: string): void;` | Show a text bubble over an element. |
| `disablePlayerPanel` | `disablePlayerPanel(player_id: number): void;` | Darken a player panel. |
| `enablePlayerPanel` | `enablePlayerPanel(player_id: number): void;` | Re-enable it. |
| `enableAllPlayerPanels` | `enableAllPlayerPanels(): void;` | Re-enable all. |

### Deprecated members and their replacements

| Deprecated | Signature | Replacement named by the stub |
|---|---|---|
| `setClientState` | `setClientState(stateName: string, args: {[key: string]: any}): void;` | `this.bga.states.setClientState` |
| `restoreServerGameState` | `restoreServerGameState(): void;` | `this.bga.states.restoreServerGameState` |
| `isCurrentPlayerActive` | `isCurrentPlayerActive(): boolean;` | `this.bga.players.isCurrentPlayerActive()` |
| `isPlayerActive` | `isPlayerActive(player_id: number): boolean;` | `this.bga.players.isPlayerActive` |
| `getActivePlayers` | `getActivePlayers(): number[];` | `this.bga.players.getActivePlayerIds` |
| `getActivePlayerId` | `getActivePlayerId(): number \| null;` | `this.bga.players.getActivePlayerId` |
| `getFormattedPlayerName` | `getFormattedPlayerName(playerId: number, params?: { replaceByYou?: boolean; }): string;` | `this.bga.players.getFormattedPlayerName` |
| `updatePageTitle` | `updatePageTitle(): void;` | `this.bga.statusBar.setTitle` (if you only want to change the title) |
| `addActionButton` | `addActionButton(id: string, label: string, method: string \| Function, destination?: string, blinking?: boolean, color?: string): void;` | `this.bga.statusBar.addActionButton` |
| `removeActionButtons` | `removeActionButtons(): void;` | `this.bga.statusBar.removeActionButtons` |
| `ajaxcall` | `ajaxcall(url: string, args: object, bind: GameGui, resultHandler: (result: any) => void, allHandler?: (err: any, result?: any) => void): void;` | `this.bga.actions.performAction` |
| `bgaPerformAction` | `bgaPerformAction(action: string, args?: any, params?: { lock?: boolean; checkAction?: boolean; checkPossibleActions?: boolean; }): Promise<any>;` | `this.bga.actions.performAction` (the catch result is now `{ message, args }` instead of `message`) |
| `checkAction` | `checkAction(action: string, nomessage?: boolean): boolean;` | `this.bga.actions.checkAction` |
| `checkPossibleActions` | `checkPossibleActions(action: string): boolean;` | `this.bga.actions.checkPossibleActions` |
| `showMoveUnauthorized` | `showMoveUnauthorized(): void;` | `this.bga.dialogs.showMoveUnauthorized` |
| `showMessage` | `showMessage(msg: string, type: 'info' \| 'error' \| 'only_to_log'): void;` | `this.bga.dialogs.showMessage` |
| `confirmationDialog` | `confirmationDialog(text: string, callback: Function, callback_cancel?: Function): void;` | `this.bga.dialogs.confirmation` (promise-based) |
| `multipleChoiceDialog` | `multipleChoiceDialog(text: string, choices: { [value: number]: string }, callback: Function): void;` | `this.bga.dialogs.multipleChoice` (promise-based) |
| `dontPreloadImage` | `dontPreloadImage(image: string): void;` | `this.bga.images.dontPreloadImage` / `dontPreloadImages` |
| `ensureSpecificGameImageLoading` | `ensureSpecificGameImageLoading( imagelist: string[]): void;` | `this.bga.images.preloadImage` / `preloadImages` |
| `bgaSetupPromiseNotifications` | same params object as B6 | `this.bga.notifications.setupPromiseNotifications` |
| `getGameUserPreference` | `getGameUserPreference(pref_id: number): number;` | `this.bga.userPreferences.get(pref_id)` |
| `setGameUserPreference` | `setGameUserPreference(pref_id: number, value: number): void;` | `this.bga.userPreferences.set(pref_id, value)` |
| `getGameAreaElement` | `getGameAreaElement(): HTMLDivElement;` | `this.bga.gameArea.getElement()` |
| `getPlayerPanelElement` | `getPlayerPanelElement(playerId: number): HTMLDivElement;` | `this.bga.playerPanels.getElement` |
| `format_string_recursive` | `format_string_recursive(log: string, args: any): string;` | `bgaFormatText` |
| `addAutomataPlayerPanel` | `addAutomataPlayerPanel(id: number, name: string, params: {...}): void;` | the stub says `this.bga.players.addAutomataPlayerPanel`; the method is declared on `PlayerPanels` (B9) |
| `addLastTurnBanner` | `addLastTurnBanner(message?: string, args?: any): void;` | `this.bga.gameArea.addLastTurnBanner` |
| `removeLastTurnBanner` | `removeLastTurnBanner(): void;` | `this.bga.gameArea.removeLastTurnBanner` |
| `addWinConditionBanner` | `addWinConditionBanner(message: string, args?: any): void;` | `this.bga.gameArea.addWinConditionBanner` |

## B15. `Counter` (`ebg.counter`)

| Method | Signature | Meaning |
|---|---|---|
| constructor | `constructor();` | `new ebg.counter()` |
| `create` | `create(target: ElementOrId, settings?: CreateCounterSettings): void;` | Bind to an existing element. `settings.value` = initial value (null to disable); `tableCounter` links to a PHP TableCounter; `playerCounter` + `playerId` link to a PHP PlayerCounter. |
| `getValue` | `getValue(): number;` | Current value. |
| `incValue` | `incValue(by: number): number;` | Increment with animation; returns the new value. |
| `setValue` | `setValue(value: number): void;` | Set without animation. |
| `toValue` | `toValue(value: number): void;` | Set with animation. |
| `disable` | `disable(): void;` | Display "-" once (setting a value shows it again). |

`interface CreateCounterSettings { value?: number | null; tableCounter?: string; playerCounter?: string; playerId?: number; }`

## B16. `Stock`, `DojoAnimation`, `Dojo`

`declare class Stock` (legacy component; no doc comments). Properties: `items: StockItems[]`, `item_type: { [cardUniqueId: number]: StockItemType }`, `selectionClass: string`, `container_div: HTMLDivElement`, `control_name: string`, `centerItems: boolean`, `image_items_per_row: number`. Methods: `create(game: GameGui, container_div: HTMLDivElement, cardwidth: number, cardheight: number): void;` `setSelectionMode(selectionMode: number): void;` `updateDisplay(from?: string): void;` `setSelectionAppearance(appearance: string): void;` `addToStock(cardUniqueId: number): void;` `addToStockWithId(cardUniqueId: number, cardId: string, from?: string): void;` `addItemType(cardUniqueId: number, cardWeight: number, cardsurl: string, imagePosition: number): void;` `getSelectedItems(): any[];` `unselectAll(): void;` `removeAll(): void;` `removeFromStockById(id: string, to?: string): void;` `removeAllTo(to: string): void;` `unselectItem(id: string): void;` `setOverlap(horizontal_percent: number, vertical_percent: number): void;` `onItemCreate(itemDiv: HTMLElement, itemType: number, itemDivId: string): any;` `onChangeSelection(control_name: string, item_id?: string ): any;`. Types: `StockItems { id: string; type: number; loc?: string; }`, `StockItemType { weight: number; image: string; image_position: number; }`.

`declare class DojoAnimation`: `duration: number;` `play(delay?: number, restart?: boolean): this;` `pause(): this;` `gotoPercent(percent: number, andPlay?: boolean): this;` `stop(gotoEnd?: boolean): this;` `status(): 'paused' | 'playing' | 'stopped';` `destroy(): void;`

`interface Dojo` ("Legacy Dojo 1.15.0 browser APIs available to BGA games"). Members (overloads condensed):

| Member | Shape | Meaning |
|---|---|---|
| `byId` | `(nodeOrId, document?)` | Node passthrough or lookup by id; null when no match. |
| `query` | `(selector: string, root?: Node \| string): DojoNodeList<T>` | CSS selector search; also wraps a node. |
| `create` | `(tag \| element, attributes?, reference?, position?: DojoPlacement)` | Create (or update) an element and place it; default position `last`. |
| `place` | `(node \| id \| html, reference, position?: DojoPlacement): Node` | Place a node or an HTML fragment; returns it. |
| `destroy` | `(node: Node \| string \| null): void` | Remove a node and its descendants. |
| `empty` | `(node: Node \| string): void` | Remove all children. |
| `attr` | `(element, name)` / `(element, name, value)` / `(element, attributes)` | Read or set attributes. |
| `style` | `(element)` / `(element, property)` / `(element, properties)` / `(element, property, value)` | Read or set styles; include units for lengths. |
| `hasClass` / `addClass` / `removeClass` / `toggleClass` | `(element: ElementOrId, classNames...)` | Class helpers. |
| `connect` / `disconnect` | `connect(source, event, listener \| scope+method, dontFix?): DojoHandle` | **`connect` is deprecated**: use `addEventListener` for DOM events. |
| `subscribe` / `unsubscribe` / `publish` | `subscribe(topic: string, listener \| scope+method): DojoHandle;` `publish(topic: string, args?: readonly unknown[]): void` | Topic messaging. |
| `hitch` | `(scope, method, ...leadingArgs)` | Bind a function to a scope. |
| `marginBox` / `contentBox` / `position` | return `DojoBox` (`l, t, w, h`) / `DojoPosition` (`x, y, w, h`) | Geometry. |
| `fadeIn` / `fadeOut` | `(options: DojoFadeOptions): DojoAnimation` | Fade animations; call `play()`. |
| `fx` | `DojoFx`: `chain(animations)`, `combine(animations)`, `wipeIn(options)`, `wipeOut(options)`, `slideTo(options & { top?, left?, units? })`, `easing` | Animation composition and effects. |
| `string` | `DojoString`: `escape`, `rep`, `pad`, `substitute`, `trim` | String helpers. |
| `clone`, `trim`, `stopEvent`, `forEach` | | Deep clone; trim; prevent default + stop propagation; array iteration. |

Supporting types: `DojoPlacement = 'before' | 'after' | 'replace' | 'only' | 'first' | 'last' | number`, `DojoClassNames`, `DojoStyles`, `DojoCallback`, `DojoAttributeValue`, `DojoAttributes`, `DojoHandle { remove(): void }`, `DojoNodeList<T>` (array with chainable `at`, `end`, `slice`, `splice`, `forEach`, `map`, `filter`, `query`, `on`, `connect`, `attr`, `style`, `addClass`, `removeClass`, `toggleClass`, `empty`), `DojoEffectOptions` (`node`, `duration` default 350, `delay`, `repeat`, `rate`, `easing`, `beforeBegin`, `onBegin`, `onAnimate`, `onPlay`, `onPause`, `onStop`, `onEnd`), `DojoFadeOptions` (adds `start`, `end`).

---

# Things the stubs do NOT declare

Names that appear in the prose docs or in older guides of this repo but are absent from both files as of this snapshot. They may exist at runtime; test before use.

PHP:

- Any state-id constant (`ST_END_GAME` etc.): see A3.
- On `Table`: `getPlayerColorByNo`, `getPlayerNoAfter`, `getPlayerNoBefore`, `onConcede`, `isSoloGame`, `forceEndOfGame`, `forceAbandon`, `getAsyncTimeLimits`, `createPrevPlayerTable`, `bIndependantMultiactiveTable`, `decorateNotifArgs`.
- On `GamestateMachine`: a second parameter of `jumpToState`; a second parameter or a return value of `checkPossibleAction`.
- On `Notify`: `doNotWriteNextNotificationsToDatabase`.
- State-class callbacks (`getArgs`, `onEnteringState`, `zombie`, `act*`) and `debug_*` functions: found by naming convention, so no signature is declared.
- `shuffle_with_keys`, `FEX_legacy_size_exceeded`.

JavaScript:

- A `notifqueue` property on `GameGui` (only the `GameNotifQueue` class is declared).
- On `GameGui`: `checkLock`, `updatePlayerOrdering`, `tooltips`, `prefs`, `format_block`, `infoDialog`, `onGameUserPreferenceChanged`, `GameModule`.
- Global functions `bga_format` and `playSound`.
- `dialogs.showMessage` types other than `'info' | 'error' | 'only_to_log'`.
- What `tableOptions.get` does for an unknown option id.
