# BGA Studio back-end components reference

Server-side (PHP) components for storing game pieces and numbers, plus local PHP unit testing. Config files (gameinfos, stats, options, preferences, zombie mode, dbmodel.sql) are in [backend-config.md](backend-config.md).

Conventions:

- **Official** = current docs (doc.studio.boardgamearena.com). **Legacy** = old wiki / old projects, included so old code is recognisable.
- "Unclear / verify" notes flag gaps or contradictions in the docs. Do not code against anything in such a note without testing it.

## Table of contents

1. [Which component to use](#1-which-component-to-use)
2. [ItemManager](#2-itemmanager)
   - [2.1 Item class and attributes](#21-item-class-and-attributes)
   - [2.2 Locations, sub-locations, filters](#22-locations-sub-locations-filters)
   - [2.3 Creating the manager and the table](#23-creating-the-manager-and-the-table)
   - [2.4 Full API](#24-full-api)
   - [2.5 Typical patterns](#25-typical-patterns)
   - [2.6 Schema upgrades](#26-schema-upgrades)
3. [PlayerCounter](#3-playercounter)
4. [TableCounter](#4-tablecounter)
5. [Counter to client synchronisation](#5-counter-to-client-synchronisation)
6. [Deck (deprecated)](#6-deck-deprecated)
7. [Migrating Deck to ItemManager](#7-migrating-deck-to-itemmanager)
8. [PHP unit testing](#8-php-unit-testing)
9. [Legacy `Table` class inventory](#9-legacy-table-class-inventory)
10. [Unclear / verify (collected)](#10-unclear--verify-collected)
11. [Sources](#11-sources)

---

## 1. Which component to use

| Need | Component | Factory | DB table |
|---|---|---|---|
| Cards, tiles, dice, tokens: anything with identity and a place | **ItemManager** (official) | `$this->bga->itemManagerFactory->createItemManager(...)` | created by `initDb()` from your item class; do not put it in `dbmodel.sql` |
| One number per player (money, energy) | **PlayerCounter** | `$this->bga->counterFactory->createPlayerCounter(...)` | `bga_player_counters`, created by `initDb()` |
| One number for the table (round, tokens left) | **TableCounter** | `$this->bga->counterFactory->createTableCounter(...)` | `bga_table_counters`, created by `initDb()` |
| Player score / tie breaker | built-in PlayerCounters `$this->bga->playerScore`, `$this->bga->playerScoreAux` | provided | `player.player_score`, `player.player_score_aux` |
| Cards in an **old** project | **Deck** (deprecated) | `$this->bga->deckFactory->createDeck('card')` | you declare it in `dbmodel.sql` |

Common lifecycle for all of them:

1. Declare a typed property on the Game class.
2. Create the component in the Game constructor, **after** `parent::__construct()`.
3. In `setupNewGame`: call `initDb()` (ItemManager, counters) and then populate. Never touch the DB in the constructor.
4. In `getAllDatas`: add the data the client needs (`fillResult` for counters, `->values()` for item collections).

New projects: use ItemManager, not Deck. The official libs page lists Deck as deprecated and kept only for old projects.

---

## 2. ItemManager

Stores game objects as **typed PHP objects** in one DB table per item class, organises them in ordered locations and sub-locations, and moves/picks/shuffles/queries them without SQL. Methods return instances of your class; multi-item results are a `Collection` keyed by item id.

Namespace: `Bga\GameFramework\Components\ItemManager\` (`Item`, `ItemField`, `ItemFieldKind`, `ItemLocation`, `Location`, `ItemManager`). Collections: `Bga\GameFramework\Helpers\Collection`.

### 2.1 Item class and attributes

```php
namespace Bga\Games\MyGame\Cards;

use Bga\GameFramework\Components\ItemManager\Item;
use Bga\GameFramework\Components\ItemManager\ItemField;
use Bga\GameFramework\Components\ItemManager\ItemFieldKind;

#[Item('card')]                      // table name; defaults to the short class name
class Card
{
    #[ItemField(kind: ItemFieldKind::ID)]
    public int $id;

    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 0)]
    public string $location;

    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 1)]
    public int|string|null $locationArg;

    #[ItemField(kind: ItemFieldKind::ORDER)]
    public int $order;

    #[ItemField] public int $suit;
    #[ItemField] public int $value;
    #[ItemField] public bool $faceUp = false;

    public string $label;            // no attribute: not persisted
}
```

Mandatory field kinds (property names are free; the `kind` assigns the role):

| Kind | Type constraint | Role |
|---|---|---|
| `ItemFieldKind::ID` | non-null `int` | Unique id, auto-generated at creation. |
| `ItemFieldKind::LOCATION` (one or more) | index 0: non-null `string`, `int` or `string\|int`. Further indexes: same base types but **nullable** | Where the item is. `locationIndex` values must start at 0 and be consecutive. |
| `ItemFieldKind::ORDER` | non-null `int` | Zero-based position inside the exact location. Kept dense (0..n-1) by the manager after moves. Lowest = beginning/bottom, highest = top. |

Attribute signatures:

| Attribute | Signature | Parameters |
|---|---|---|
| `Item` | `#[Item(?string $tableName = null)]` | Table name; default is the short class name. One table name can belong to only one managed class per request. |
| `ItemField` | `#[ItemField(?ItemFieldKind $kind = null, ?string $type = null, ?string $dbField = null, bool $serialize = false, int $locationIndex = 0)]` | `kind`: `ID`, `LOCATION`, `ORDER`, or `null` for a custom field. `type`: normally inferred; allowed `bool`, `int`, `float`, `double`, `string`, `json`. `dbField`: column name, default = property name. `serialize`: store an object with PHP serialisation instead of JSON. `locationIndex`: position of a LOCATION field. |

Custom field storage (inferred from the PHP type of a **typed public property**):

| PHP type | Stored as |
|---|---|
| `bool`, `int`, `float`, `string` | scalar column |
| backed enum | scalar column of the backing type |
| array, other object, interface | JSON; objects are rebuilt as their declared class on read |
| nullable | `NULL` when null |
| object with `serialize: true` | PHP-serialised (only when really required) |

### 2.2 Locations, sub-locations, filters

Every top-level location name must be **registered** before use.

`new ItemLocation(string|int $name, bool $randomPick = false, string|int|ItemLocation|null $autoReshuffleFrom = null, ?callable $autoReshuffleCallback = null)`

| Parameter | Effect |
|---|---|
| `$name` | Accepted top-level location. A name ending in `*` or `%` registers a **prefix wildcard** (`'played*'` accepts `played1`, `played2`, ...). Prefer a second LOCATION field when the suffix is structured data such as a player. |
| `$randomPick` | Shuffle this location before every pick (a bag). |
| `$autoReshuffleFrom` | Another registered location that is moved into this one and shuffled when a pick does not find enough items. |
| `$autoReshuffleCallback` | Called after an automatic reshuffle (e.g. to notify players). Arguments not documented. |

`ItemLocation::getDefaults(bool $reshuffleDiscardToDeck = true)` returns declarations for `deck`, `discard`, `table`, `hand`; by default the deck auto-reshuffles from the discard.

Writing a location (accepted wherever a method takes `Location|array|string|int`):

```php
'deck'                               // second part null
['hand', $playerNo]                  // list of parts
Location::from('hand', $playerNo)    // explicit object
```

| Helper | Signature | Use |
|---|---|---|
| `Location::from` | `Location::from(array\|string\|int\|Location $location, string\|int\|null ...$locations)` | Concrete location, from one list, one Location, or separate parts. |
| `Location::filter` | `Location::filter(array\|string\|int\|Location $location, string\|int\|array\|null ...$locations)` | **Read-only** filter. `null` part = any value at that index; array part = any of these values. Only valid with `getItemsInLocation` and `countItemsInLocation`. |

Read semantics:

- Omitted trailing parts are unconstrained: `getItemsInLocation('hand')` returns every player's hand.
- A `null` in a non-trailing part is a wildcard, so later parts can still be constrained.
- `Location::filter('hand', [12, 34])` = hands of 12 and 34. `Location::filter([['deck', 'discard']])` = deck or discard (the nested array is the filter for index 0).
- Moving and picking always need a **concrete** location.
- Methods documented as taking "concrete location parts" (`shuffle`, `getItemOnTop`, `getItemsOnTop`, `getMaxOrderInLocation`, `changeIdsForLocation`) act on everything matching the parts you give: pass every sub-location part if you mean one sub-location (shuffling `'hand'` alone would treat all hands together).

> Confirmed against `_ide_helper.php`: `Location` is `Bga\GameFramework\Components\ItemManager\Location` (same namespace as `ItemLocation`), so `use Bga\GameFramework\Components\ItemManager\Location;`. It has public properties `array $locations` and `bool $filter`.

### 2.3 Creating the manager and the table

Factory (preferred):

`$this->bga->itemManagerFactory->createItemManager(string $className, ?callable $classNameResolver = null, array $locations = [], ?callable $dbUpdateCallback = null, ?callable $countChangeCallback = null): ItemManager`

| Parameter | Meaning |
|---|---|
| `$className` | Class carrying `#[Item]`. |
| `$classNameResolver` | `fn(?array $row): ?string`. Receives a DB row (or `null`), returns the concrete class to instantiate; it must extend the managed base class. `null` = base class. Enables per-type subclasses with behaviour. Row keys are DB column names. |
| `$locations` | `ItemLocation[]` registered immediately. |
| `$dbUpdateCallback` | `function(string $tableName, array $linesByItemId, string $operation): void`; `$operation` is `'INSERT'` or `'UPDATE'`. |
| `$countChangeCallback` | `function(string $tableName, array $changesByLocation): void`. Shape confirmed against `_ide_helper.php`: `array<string, array{location: array<int, string\|int\|null>, count: int}>`, i.e. the array is **keyed by the encoded location** and each value has `location` (array of location parts) and `count`. |

The two callbacks exist for mirroring server-side changes; ordinary games rarely need them.

Direct construction (`new ItemManager(string $className, ?callable $classNameResolver = null, ?callable $dbUpdateCallback = null, ?callable $countChangeCallback = null)`) works but does not register locations; use the factory.

Recommended wrapper: a domain manager class that owns the ItemManager, so rules, queries and notifications for that item type live together.

```php
class CardManager
{
    private ItemManager $items;

    public function __construct(private Game $game)
    {
        $this->items = $game->bga->itemManagerFactory->createItemManager(
            Card::class,
            classNameResolver: fn(?array $row) => match ((int)($row['suit'] ?? 0)) {
                4 => TrumpCard::class,       // must extend Card
                default => null,
            },
            locations: ItemLocation::getDefaults(),
        );
    }

    public function initDb(): void { $this->items->initDb(); }

    public function setup(): void
    {
        $rows = [];
        foreach ([1, 2, 3, 4] as $suit) {
            foreach (range(2, 14) as $value) {
                $rows[] = ['location' => 'deck', 'suit' => $suit, 'value' => $value];
            }
        }
        $this->items->createItems($rows);
        $this->items->shuffle('deck');
    }
}
```

```php
// Game::setupNewGame, at the beginning
$this->cardManager->initDb();
$this->cardManager->setup();
```

### 2.4 Full API

In the tables, `Loc` abbreviates `Location|array|string|int`.

**Setup and locations**

| Method | Signature | Behaviour |
|---|---|---|
| `initDb` | `initDb()` | Creates the table from the class. Call at the start of `setupNewGame`, before `createItems` or any query. |
| `addLocation` | `addLocation(ItemLocation $location)` | Register one location. |
| `addLocations` | `addLocations(array $locations)` | Register several. Duplicate names or an unknown `autoReshuffleFrom` raise a configuration exception. |
| `getLocationByName` | `getLocationByName(string\|int $locationName)` | Registered `ItemLocation` (prefix wildcards included) or `null`. |

**Creating**

| Method | Signature | Behaviour |
|---|---|---|
| `createItems` | `createItems(array $itemsTypes)` | Each entry is an array keyed by **PHP property names** of `#[ItemField]` properties. Special key `item_nbr` = number of copies (default 1). Location is mandatory. Id auto-generated; ORDER appended at the end of each location unless supplied. Unknown properties, invalid locations or negative `item_nbr` raise a configuration exception. **Input rows are randomised before insertion**, so ids do not leak types. **Returns nothing**: query afterwards if ids are needed. |

**Picking** (draw from the top)

| Method | Signature | Behaviour |
|---|---|---|
| `pickItem` | `pickItem(Loc $from, Loc $to)` | Takes the top item of a concrete location, puts it on top (end) of the destination, returns the updated item or `null` if none. |
| `pickItems` | `pickItems(int $number, Loc $from, Loc $to)` | Up to `$number` items; returns a Collection keyed by id, possibly smaller. With `randomPick` the source is shuffled first. With `autoReshuffleFrom` and too few items: remaining source items are taken first, then the reshuffle location is moved in and shuffled, then picking continues. |

**Moving and ordering**

| Method | Signature | Behaviour |
|---|---|---|
| `moveItem` | `moveItem(object\|int $itemOrItemId, Loc $to, ?int $order = null)` | Appends to the destination by default. `$order` inserts before the item currently at that position (`0` = bottom/first). If an object is passed, its LOCATION and ORDER properties are updated to the persisted values. |
| `moveItems` | `moveItems(array\|Collection $itemsOrItemIds, Loc $to, bool $prepend = false)` | Moves objects/ids as one block keeping their relative order; appended, or put at the beginning with `$prepend`. Duplicate ids are moved once. |
| `moveAllItemsInLocation` | `moveAllItemsInLocation(Loc\|null $from, Loc $to)` | Everything in `$from` goes to the end of `$to`, relative order kept. `$from = null` gathers **all** items. |
| `setItemOrder` | `setItemOrder(object\|int $itemOrItemId, int $order)` | Reposition inside the current location; clamped to bounds. |
| `getMaxOrderInLocation` | `getMaxOrderInLocation(Loc $location)` | Highest ORDER among matching items; `0` when nothing matches (indistinguishable from a single item at order 0). |

Affected locations are re-indexed to consecutive orders from 0 after moves.

**Reading**

| Method | Signature | Behaviour |
|---|---|---|
| `getItemById` | `getItemById(int $id)` | Item or `null`. |
| `getItemsByIds` | `getItemsByIds(array $ids, ?string $sortByField = null, bool $reversed = false)` | Optional sort by a managed property name; `$reversed` = descending. |
| `getItemsInLocation` | `getItemsInLocation(Loc $location, bool $reversed = false, ?int $limit = null, ?string $sortByField = null)` | Accepts filters. Default sort: ORDER ascending (bottom to top). |
| `countItemsInLocation` | `countItemsInLocation(Loc $location)` | Accepts filters. |
| `getItemOnTop` | `getItemOnTop(Loc $location)` | Highest ORDER item or `null`. No auto-reshuffle is described for peeking. |
| `getItemsOnTop` | `getItemsOnTop(int $number, Loc $location)` | Up to `$number`, ordered from the top downward. |
| `getAllItems` | `getAllItems(?int $limit = null)` | Everything; **no ordering guaranteed**. |
| `getItemsByFieldName` | `getItemsByFieldName(string $fieldName, mixed $values, ?int $limit = null, ?string $sortByField = null, bool $reversed = false)` | Property equals value, or any of an array of values. Empty array = empty Collection. Sorted only if `$sortByField` given. |
| `getItemsByFieldNames` | `getItemsByFieldNames(array $filters, ?int $limit = null, ?string $sortByField = null, bool $reversed = false)` | AND of several filters. Forms: `['type' => [3,4], 'location' => 'hand']` or `[['type', [3,4]], ['location', 'hand']]`. Empty filter list = all items. |
| `getItemsByField` | `getItemsByField(ItemField $field, mixed $values, ?int $limit = null, ?string $sortByField = null, bool $reversed = false)` | `ItemField`-object variant; prefer the name variant. |
| `getItemsByFields` | `getItemsByFields(array $filters, ?int $limit = null, ?string $sortByField = null, bool $reversed = false)` | Entries `[$field, $values]`, ANDed; prefer the name variant. |
| `getItemFromDb` | `getItemFromDb(?array $dbItem)` | Raw DB row to typed item (uses the class-name resolver); `null` for null/empty row. |

All multi-item reads return a `Collection` keyed by item id. Call `->values()` to get a plain 0-based list, **especially before sending to the client** (otherwise JSON becomes an object keyed by id and order is lost).

**Updating**

Changing a property on the PHP object does **not** persist it.

| Method | Signature | Behaviour |
|---|---|---|
| `updateItem` | `updateItem(object $item, array\|string\|null $fields = null)` | Persist one property name, a list of names, or (`null`) every persisted property except the id. |
| `updateItems` | `updateItems(array\|Collection $items, array\|string\|null $fields = null)` | Same for several objects. |
| `updateAllItems` | `updateAllItems(string $fieldName, mixed $value)` | Same value for that property on **every row** of the table. Not for the id. |

**Shuffling and hiding identity**

| Method | Signature | Behaviour |
|---|---|---|
| `shuffle` | `shuffle(Loc $location)` | Randomises ORDER of matching items; ids and locations unchanged. |
| `changeIds` | `changeIds(array\|Collection $itemsOrItemIds)` | Gives the items new ids; returns `[oldId => newId]`. Passed objects get their id property updated. Use when previously visible items become hidden again so they cannot be tracked by id. |
| `changeIdsForLocation` | `changeIdsForLocation(Loc $location)` | Same for everything in a location; returns no mapping. |

### 2.5 Typical patterns

```php
// Deal 5 to each player (after the player table is populated)
foreach ($this->loadPlayersBasicInfos() as $player) {
    $no = (int)$player['player_no'];
    $this->cards->pickItems(5, 'deck', ['hand', $no]);
}

// getAllDatas: private hand as a list, public counts
$result['hand']      = $this->cards->getItemsInLocation(['hand', $currentPlayerNo])->values();
$result['deckCount'] = $this->cards->countItemsInLocation('deck');

// Play a card to the table, flip it
$card = $this->cards->getItemById($cardId);
if ($card === null || $card->location !== 'hand' || $card->locationArg != $playerNo) {
    // reject the action with the framework's user-facing exception
}
$card->faceUp = true;
$this->cards->updateItem($card, 'faceUp');
$this->cards->moveItem($card, 'table');

// New round: gather everything, reshuffle, and forget identities
$this->cards->moveAllItemsInLocation(null, 'deck');
$this->cards->changeIdsForLocation('deck');
$this->cards->shuffle('deck');

// Put a card on the bottom of the deck
$this->cards->moveItem($card, 'deck', 0);

// Peek at the top 3 without drawing
$top3 = $this->cards->getItemsOnTop(3, 'deck')->values();

// A bag of tokens that is always drawn randomly, and a deck reshuffled with a log line
$locations = [
    new ItemLocation('bag', randomPick: true),
    new ItemLocation('discard'),
    new ItemLocation('deck', autoReshuffleFrom: 'discard',
        autoReshuffleCallback: fn() => $this->bga->notify->all('reshuffle', clienttranslate('The discard pile is shuffled into the deck'))),
    new ItemLocation('hand'),
];
```

Gotchas:

- Location parts are stored values: decide once whether sub-locations hold player **ids** or player **numbers** and stay consistent (official examples use player numbers).
- Typed properties mean real ints/bools, unlike Deck's all-string arrays.
- `createItems` does not return the created items.
- Hidden information: never send items from hidden locations to clients; item ids are stable identifiers, so use `changeIds*` when a known item returns to a hidden pile.

### 2.6 Schema upgrades

`upgradeTableDbAddColumns(array $fieldNames)`: adds DB columns for properties newly marked `#[ItemField]` on a game with existing tables. Pass PHP property names; existing columns are skipped. It only adds columns; data migrations or other alterations need explicit SQL through `applyDbUpgradeToAllDB`.

```php
public function upgradeTableDb($fromVersion)
{
    if ($fromVersion <= 2609011200) {
        $this->cards->upgradeTableDbAddColumns(['faceUp', 'target']);
    }
}
```

---

## 3. PlayerCounter

One persistent integer per player (money, energy, ...), with optional bounds, visibility rules and automatic front-end updates. Classes: `Bga\GameFramework\Components\Counters\PlayerCounter`, `...\Counters\CounterVisibility`; messages: `Bga\GameFramework\NotificationMessage`.

### 3.1 Creation

```php
createPlayerCounter(
    string $name,
    ?int $min = 0,
    ?int $max = null,
    CounterVisibility|callable $visibility = CounterVisibility::VISIBLE,
    bool $useNo = false,
    ?bool $strict = null,
): PlayerCounter
```

| Parameter | Meaning |
|---|---|
| `$name` | Counter name; unique among player counters. Also the default `gamedatas` field and the `name` in notifications. |
| `$min`, `$max` | Bounds, inclusive; `null` removes a bound. Default min **0**, no max: going negative throws unless you pass `min: null`. |
| `$visibility` | `CounterVisibility::VISIBLE` (everyone sees values), `SELF` (each player sees only their own; others see "-"), `HIDDEN` (nobody; shown as "-"). Or a zero-argument callable returning one of those. |
| `$useNo` | `true`: `initDb`, `get`, `set`, `inc` take player **numbers** and `getAll` is keyed by number. `false` (default): player ids. |
| `$strict` | Reject players not at the table. When omitted: **on** for player numbers, **off** for ids. |

```php
// Game.php
use Bga\GameFramework\Components\Counters\PlayerCounter;
use Bga\GameFramework\Components\Counters\CounterVisibility;

public PlayerCounter $energy;

// constructor, after parent::__construct()
$this->energy = $this->bga->counterFactory->createPlayerCounter('energy', useNo: true);

// setupNewGame ($players is keyed by player id)
$nos = array_map(fn($id) => (int)$this->getPlayerNoById((int)$id), array_keys($players));
$this->energy->initDb($nos, initialValue: 3);

// getAllDatas, after $result['players'] is filled
$this->energy->fillResult($result);
```

### 3.2 API

| Method | Signature | Behaviour |
|---|---|---|
| `initDb` | `initDb(array $playerIdsOrNos, int $initialValue = 0)` | Creates table `bga_player_counters` if needed and the rows. Call from `setupNewGame`, or from `upgradeTableDb` when adding a counter to an existing game. Pass numbers with `useNo: true`, else ids (`array_keys($players)`); a game with an automaton may add the automaton's id. |
| `get` | `get(int $playerIdOrNo): int` | Throws `UnknownPlayerException` if the player was not initialised. |
| `set` | `set(int $playerIdOrNo, int $value, ?NotificationMessage $message = new NotificationMessage()): int` | Stores, sends a `setPlayerCounter` notification, returns the new value. Throws `OutOfRangeCounterException`, `UnknownPlayerException`. |
| `inc` | `inc(int $playerIdOrNo, int $inc, ?NotificationMessage $message = new NotificationMessage()): int` | Adds (negative allowed), notifies with `setPlayerCounter`, returns the new value. **If `$inc` is 0 no notification is sent.** Same exceptions. |
| `setAll` | `setAll(int $value, ?NotificationMessage $message = new NotificationMessage()): int` | Same value for everyone; notification type `setPlayerCounterAll`. Throws `OutOfRangeCounterException`. **Ignores visibility** (value is always public in the notification). |
| `getAll` | `getAll(): array` | Values keyed by player id, or by number with `useNo`. Not filtered by visibility. |
| `getMin` | `getMin(): int` | "Return the lowest value" (same wording in `_ide_helper.php`; see Unclear). |
| `getMax` | `getMax(): int` | "Return the highest value" (see Unclear). |
| `fillResult` | `fillResult(array &$result, ?string $fieldName = null, ?int $currentPlayerId = null)` | For `getAllDatas`: writes the value into each `$result['players'][...]` entry under the counter name (or `$fieldName`). For `SELF` visibility pass the viewer's **player id** in `$currentPlayerId`, even if the counter uses numbers. |
| `setVisibility` | `setVisibility(CounterVisibility\|callable $visibility)` | Replace the policy. Sends nothing. |
| `isVisible` / `isHidden` / `isSelf` | `(): bool` | Current resolved policy. |
| `setUseNo` | `setUseNo(bool $useNo)` | Switch id/number mode. |
| `setStrict` | `setStrict(bool $strict)` | Toggle validation that the player exists at the table. |

The `$message` argument:

| Value | Effect |
|---|---|
| `new NotificationMessage(clienttranslate('...'), [...extra args])` | Notification with a log line; front-end counter updated. |
| omitted (the default, `new NotificationMessage()`), or any empty message | Notification without a log line; front-end counter updated. |
| `null` | **No notification at all**: the front end is not updated. |

Arguments automatically available to the message and to JS handlers: `name`, `value`, `oldValue`, `inc`, `absInc` (absolute increment, for "loses ${absInc}" wording), `playerId` (always the **id**, even in number mode), `player_name`. Add only your own extras.

```php
use Bga\GameFramework\NotificationMessage;

$this->game->energy->inc($playerNo, -2, new NotificationMessage(
    clienttranslate('${player_name} spends ${absInc} energy on ${card_name}'),
    ['card_name' => $card->label],
));
$this->game->energy->inc($playerNo, 1);   // message omitted: default empty message, front end updated, no log line
```

### 3.3 Dynamic visibility

`visibility` (factory or `setVisibility`) may be a zero-argument callable returning a `CounterVisibility`.

- It is stored, not called at creation; it runs on **every** visibility check (`isVisible`/`isHidden`/`isSelf`, inside `fillResult`, and for each `set`/`inc` notification). Not cached; may run several times per operation, so it must be side-effect free and stable within one operation. Read live game data inside it instead of capturing a value.
- Changing the policy, or the data it depends on, sends nothing and does not refresh clients. Send your own notification to reveal or hide values at that moment.
- Visibility filters only `fillResult` and the automatic `set`/`inc` notifications. It does not filter `getAll`, other server reads, or anything you send yourself.
- `setAll` never checks visibility: for a counter that can be `SELF` or `HIDDEN`, pass `null` as message and update clients privately yourself, or loop with `set`.

```php
$this->energy = $this->bga->counterFactory->createPlayerCounter(
    'energy',
    visibility: fn() => $this->isEnergyPublic() ? CounterVisibility::VISIBLE : CounterVisibility::SELF,
    useNo: true,
);
// getAllDatas
$this->energy->fillResult($result, currentPlayerId: $currentPlayerId);
```

### 3.4 Built-in score counters

`$this->bga->playerScore` and `$this->bga->playerScoreAux` are PlayerCounters provided by the framework. They write `player_score` / `player_score_aux` and drive the standard score display, so never update those columns by hand.

- No minimum; start at 0. For another start value: `$this->bga->playerScore->setAll(2)` in setup (as written in the docs, message omitted).
- Default: player **ids**, non-strict. To use numbers call `$this->bga->playerScore->setUseNo(true)` in the constructor after `parent::__construct()`.

> **Settled (confirmed against `_ide_helper.php`).** The `$message` parameter of `set` / `inc` / `setAll` (PlayerCounter and TableCounter) is **optional**; its default is `new NotificationMessage()`, and `NotificationMessage::__construct(string $message = '', array $args = [])` makes that an empty message: "Empty message for no log, null for no notif at all (the front will not be updated)". So omitting it notifies the front end without a log line.
>
> **Unclear / verify.** `getMin()` / `getMax()` are described only as returning "the lowest/highest value" (the stub repeats that wording): it is not clear whether that is the configured bound or the extreme among current player values.

---

## 4. TableCounter

One persistent integer for the whole table (round number, supply size). Class `Bga\GameFramework\Components\Counters\TableCounter`.

`createTableCounter(string $name, ?int $min = 0, ?int $max = null): TableCounter` (name unique among table counters; default min 0, no max; `null` removes a bound; no visibility options).

| Method | Signature | Behaviour |
|---|---|---|
| `initDb` | `initDb(int $initialValue = 0)` | Creates `bga_table_counters` if needed. Call from `setupNewGame`. |
| `get` | `get(): int` | Current value. |
| `set` | `set(int $value, ?NotificationMessage $message = new NotificationMessage()): int` | Stores, sends `setTableCounter`, returns new value. Throws `OutOfRangeCounterException`. |
| `inc` | `inc(int $inc, ?NotificationMessage $message = new NotificationMessage()): int` | Adds, sends `setTableCounter`, returns new value. No notification when `$inc` is 0. Throws `OutOfRangeCounterException`. |
| `fillResult` | `fillResult(array &$result, ?string $fieldName = null)` | For `getAllDatas`: sets `$result[<name or fieldName>]` (top level, not under `players`). |

`$message` semantics are the same as for PlayerCounter (message = log + update, empty = update only, `null` = nothing sent). Automatic notification args: `name`, `value`, `oldValue`, `inc`, `absInc`.

```php
use Bga\GameFramework\Components\Counters\TableCounter;

public TableCounter $round;

$this->round = $this->bga->counterFactory->createTableCounter('round', min: 1); // constructor
$this->round->initDb(initialValue: 1);                                          // setupNewGame
$this->round->fillResult($result);                                              // getAllDatas
$this->game->round->inc(1, new NotificationMessage(clienttranslate('Round ${value} begins'), []));
```

---

## 5. Counter to client synchronisation

The server component and the front-end `ebg.counter` are linked by **counter name**. Once linked, every `set`/`inc` that sends a notification updates the on-screen number with no game-specific JS.

Player counter (JS `setup`):

```js
for (const player of Object.values(gamedatas.players)) {
  const playerNo = this.bga.players.getPlayerNoById(Number(player.id));
  this.bga.playerPanels.getElementByNo(playerNo).insertAdjacentHTML('beforeend',
    `<div><span id="energy-counter-${playerNo}"></span> ${_('Energy')}</div>`);
  const counter = new ebg.counter();
  counter.create(`energy-counter-${playerNo}`, {
    value: player.energy,            // put there by fillResult
    playerCounter: 'energy',         // PHP counter name
    playerId: this.bga.players.getPlayerIdByNo(playerNo),   // always the player ID
  });
}
```

Table counter:

```js
this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `<span id="round-counter"></span>`);
const counter = new ebg.counter();
counter.create('round-counter', { value: gamedatas.round, tableCounter: 'round' });
```

Optional handlers for extra UI reactions (predefined notification names):

| Notification | Sent by | Args |
|---|---|---|
| `setPlayerCounter` | PlayerCounter `set` / `inc` | `name, value, oldValue, inc, absInc, playerId, player_name` |
| `setPlayerCounterAll` | PlayerCounter `setAll` | value for all players (always public) |
| `setTableCounter` | TableCounter `set` / `inc` | `name, value, oldValue, inc, absInc` |

```js
async notif_setPlayerCounter(args) {
  if (args.name === 'energy') {
    const playerNo = this.bga.players.getPlayerNoById(args.playerId);  // notifs carry IDs
    this.playerTables[playerNo].setEnergy(args.value);                 // game-defined
  }
}
async notif_setTableCounter({ name, value }) {
  if (name === 'round') { /* update round marker */ }
}
```

Rules of thumb:

- The display element must exist before `counter.create`.
- Notifications always carry the player **id**, even when PHP uses numbers.
- Passing `null` as message means the client is never told: only do that when you send your own update.
- Hidden/self values arrive as "-" through `fillResult`; revealing them later is your job (custom notification).

---

## 6. Deck (deprecated)

Official status: deprecated, "don't use it for new projects"; documented only on the wiki. Class `Bga\GameFramework\Components\Deck`. This section exists to read and maintain old games.

### 6.1 Model

Each card is an associative array with five properties (all returned as **strings**, even numeric columns):

| Property | Type in DB | Meaning |
|---|---|---|
| `id` | int, auto | Unique card id, generated by `createCards`. |
| `type` | short string | Kind of card (e.g. suit). Constant. |
| `type_arg` | int | Second kind discriminator (e.g. rank). Constant. |
| `location` | short string | Where the card is. |
| `location_arg` | int | Meaning depends on location. |

Location conventions built into the component:

| `location` | `location_arg` | Notes |
|---|---|---|
| `deck` | position in the pile; **highest value = next card drawn** | Face-down draw pile. |
| `hand` | owner's player id | `pickCard(s)` put cards here. |
| `discard` | pile position | Source for auto-reshuffle. |
| anything else | free | Custom locations (`cardsontable`, ...). |

Table schema (in `dbmodel.sql`, one table per Deck; the table name is free but the **column names must be exactly these**):

```sql
CREATE TABLE IF NOT EXISTS `card` (
  `card_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `card_type` varchar(16) NOT NULL,
  `card_type_arg` int(11) NOT NULL,
  `card_location` varchar(16) NOT NULL,
  `card_location_arg` int(11) NOT NULL,
  PRIMARY KEY (`card_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;
```

Column sizes may be enlarged and extra columns added (extra columns need hand-written SQL). **Gotcha:** `varchar(16)` silently truncates; a location name containing a player id (8+ digits) easily overflows and causes very confusing bugs. Widen the column.

### 6.2 Creation

```php
// constructor (official form)
$this->cards = $this->bga->deckFactory->createDeck('card');   // createDeck(string $tableName): Deck
// optional, right after creation
$this->cards->autoreshuffle = true;
```

Legacy spellings of the same thing: `$this->deckFactory->createDeck('card')` (wiki), and older still `self::getNew("module.common.deck")` followed by `->init('card')` (`init($table_name)` must precede every other call). Several Decks can coexist, one table each.

### 6.3 API

Return shapes: "card" = the 5-key array above; "cards" = array of cards. The signatures below are shown untyped as on the wiki; `_ide_helper.php` declares typed versions of all of them (ids and `location_arg` are `int`, locations `string`, pick methods return `?array`), listed in [api-signatures.md](api-signatures.md) section A17.

| Method | Signature | Behaviour / return |
|---|---|---|
| `init` | `init($table_name)` | Binds to the DB table. Done for you by `createDeck`. |
| `createCards` | `createCards($cards, $location = 'deck', $location_arg = null)` | `$cards` = list of `['type' => .., 'type_arg' => .., 'nbr' => ..]`. Creates all cards in **one** location; per-card location in the array is ignored. Bulk-optimised: do not call per card. Only in `setupNewGame` (constructor = DB errors). |
| `pickCard` | `pickCard($location, $player_id)` | Top card of a pile to that player's `hand`. Returns card or `null`. Auto-reshuffle aware. |
| `pickCards` | `pickCards($nbr, $location, $player_id)` | Up to `$nbr` cards to hand. Returns cards keyed by card id (may be fewer), or `null` if the pile was empty. Takes remaining cards first, then reshuffles, then continues. |
| `pickCardForLocation` | `pickCardForLocation($from_location, $to_location, $location_arg = 0)` | Like `pickCard` to any location. Auto-reshuffle aware. |
| `pickCardsForLocation` | `pickCardsForLocation($nbr, $from_location, $to_location, $location_arg = 0, $no_deck_reform = false)` | Like `pickCards` to any location; `$no_deck_reform = true` disables auto-reshuffle for this call. |
| `moveCard` | `moveCard($card_id, $location, $location_arg = 0)` | Move one card. `location_arg` becomes 0 if omitted. |
| `moveCards` | `moveCards($cards, $location, $location_arg = 0)` | `$cards` = array of ids. |
| `insertCard` | `insertCard($card_id, $location, $location_arg)` | Insert into an ordered pile at that position, shifting cards at and after it up by one. |
| `insertCardOnExtremePosition` | `insertCardOnExtremePosition($card_id, $location, $bOnTop)` | Put on top (`true`) or bottom (`false`) of a pile. |
| `moveAllCardsInLocation` | `moveAllCardsInLocation($from_location, $to_location, $from_location_arg = null, $to_location_arg = 0)` | `$from_location = null` moves every card. Optional filter on source arg. **Resets `location_arg`** to `$to_location_arg` (0 by default). |
| `moveAllCardsInLocationKeepOrder` | `moveAllCardsInLocationKeepOrder($from_location, $to_location)` | Same but leaves `location_arg` untouched. |
| `playCard` | `playCard($card_id)` | Alias of `insertCardOnExtremePosition($card_id, 'discard', true)`. |
| `getCard` | `getCard($card_id)` | Card or `null`. |
| `getCards` | `getCards($cards_array)` | Cards for the ids. **Throws** if an id is missing or duplicated. |
| `getCardsInLocation` | `getCardsInLocation($location, $location_arg = null, $order_by = null)` | Empty array if none. `$order_by` is a **DB column name** (`card_id`, `card_type`, ...). **Return shape changes:** without `$order_by` an associative array keyed by card id; with it a plain 0-based list. |
| `countCardInLocation` | `countCardInLocation(string $location, ?int $location_arg = null): int\|string` | Count; may come back as a numeric string, so cast. `_ide_helper.php` also declares the plural spelling `countCardsInLocation` with the same signature. |
| `getCardsFromLocation` | `getCardsFromLocation(array $cards_array, string $location, ?int $location_arg = null): array` | Declared in `_ide_helper.php`: like `getCards`, but raises an exception if the cards are not in that location. |
| `countCardsInLocations` | `countCardsInLocations()` | `['deck' => 12, 'hand' => 21, ...]`. |
| `countCardsByLocationArgs` | `countCardsByLocationArgs($location)` | `[location_arg => count]`, e.g. hand sizes by player id. |
| `getPlayerHand` | `getPlayerHand($player_id)` | Alias of `getCardsInLocation('hand', $player_id)`. |
| `getCardOnTop` | `getCardOnTop($location)` | Top card or `null`. Never triggers auto-reshuffle. |
| `getCardsOnTop` | `getCardsOnTop($nbr, $location)` | Up to `$nbr` cards (empty array if none). Never triggers auto-reshuffle. |
| `getExtremePosition` | `getExtremePosition($bGetMax, $location)` | Max (`true`) or min (`false`) `location_arg` in a pile. Rarely needed. |
| `getCardsOfType` | `getCardsOfType($type, $type_arg = null)` | Cards of a type, any location. |
| `getCardsOfTypeInLocation` | `getCardsOfTypeInLocation(mixed $type, ?int $type_arg, string $location, ?int $location_arg = null): array` | `$type_arg` has no default (confirmed against `_ide_helper.php`): pass `null` explicitly. |
| `shuffle` | `shuffle($location)` | Shuffles a pile and **rewrites all `location_arg`** in it to the new order (0 to N-1). |

### 6.4 Auto-reshuffle

| Property | Value | Effect |
|---|---|---|
| `autoreshuffle` | `true` | When a pick needs a card and `deck` is empty, `discard` is shuffled into `deck`. Off by default. |
| `autoreshuffle_trigger` | `['obj' => $this, 'method' => 'deckAutoReshuffle']` | Callback after a reshuffle (to notify players). |
| `autoreshuffle_custom` | `['deck' => 'discard']` (replace with your names) | Map draw location to refill location for non-standard names. |

### 6.5 Gotchas

- `insertCardOnExtremePosition` on an empty location yields `location_arg` 1..N (top) or -1..-N (bottom), whereas `shuffle` produces 0..N-1: position arithmetic that assumes one scheme breaks on the other.
- `pickCards` returns `null` (not `[]`) when nothing could be picked; `getCardsOnTop` returns `[]`.
- `moveCard` without a third argument zeroes `location_arg`; for hands always pass the player id.
- All values are strings: cast before strict comparisons.
- The framework note: Deck's shuffle currently uses PHP `shuffle`; always shuffle through the component.

### 6.6 Typical legacy pattern

```php
// new hand
$this->cards->moveAllCardsInLocation(null, 'deck');
$this->cards->shuffle('deck');
foreach ($this->loadPlayersBasicInfos() as $playerId => $player) {
    $cards = $this->cards->pickCards(13, 'deck', $playerId);
    $this->bga->notify->player($playerId, 'newHand', '', ['cards' => $cards]);   // private
}
// play to the table
$this->cards->moveCard($cardId, 'cardsontable', $playerId);
// getAllDatas
$result['hand'] = $this->cards->getCardsInLocation('hand', $currentPlayerId);
```

---

## 7. Migrating Deck to ItemManager

1. Write an item class mapped onto the existing columns with `dbField`:

```php
#[Item('card')]
class Card
{
    #[ItemField(kind: ItemFieldKind::ID, dbField: 'card_id')]
    public int $id;
    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 0, dbField: 'card_location')]
    public string $location;
    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 1, dbField: 'card_location_arg')]
    public ?int $location_arg;
    #[ItemField(kind: ItemFieldKind::ORDER)]
    public int $order;                       // new column
    #[ItemField(dbField: 'card_type')]
    public int $type;                        // may be renamed, e.g. $suit
    #[ItemField(dbField: 'card_type_arg')]
    public int $type_arg;
}
```

2. Remove the `CREATE TABLE` from `dbmodel.sql` (ItemManager creates the table).
3. Upgrade running tables: Deck overloaded `card_location_arg` as pile order, ItemManager needs a separate `order` column and a nullable second location.

```php
function upgradeTableDb($from_version)
{
    if ($from_version <= 2605041658) {
        $this->applyDbUpgradeToAllDB(
            "ALTER TABLE `DBPREFIX_card` ADD `order` INT DEFAULT 0, MODIFY `card_location_arg` INT NULL");
        // repeat for every location where location_arg meant "position"
        $this->applyDbUpgradeToAllDB(
            "UPDATE `DBPREFIX_card` SET `order` = `card_location_arg` WHERE `card_location` = 'deck'");
        $this->applyDbUpgradeToAllDB(
            "UPDATE `DBPREFIX_card` SET `card_location_arg` = NULL WHERE `card_location` = 'deck'");
    }
}
```

4. Fix call sites: `$card['type']` becomes `$card->type`; values are now properly typed instead of strings.

Method mapping:

| Deck | ItemManager |
|---|---|
| `createCards($cards, $loc)` with `nbr` | `createItems([...])` with `item_nbr`, location per row |
| `pickCard($loc, $pid)` / `pickCards` / `pickCard(s)ForLocation` | `pickItem($from, ['hand', $p])` / `pickItems($n, $from, $to)` |
| `moveCard`, `moveCards` | `moveItem`, `moveItems` |
| `insertCardOnExtremePosition($id, $loc, true/false)`, `playCard` | `moveItem($id, $loc)` (top) / `moveItem($id, $loc, 0)` (bottom) |
| `insertCard($id, $loc, $pos)` | `moveItem($id, $loc, $pos)` |
| `moveAllCardsInLocation` / `...KeepOrder` | `moveAllItemsInLocation` (keeps relative order) |
| `getCard`, `getCards` | `getItemById`, `getItemsByIds` |
| `getCardsInLocation`, `getPlayerHand` | `getItemsInLocation` |
| `countCardInLocation` | `countItemsInLocation` |
| `countCardsInLocations`, `countCardsByLocationArgs` | no direct equivalent documented; count per location/filter |
| `getCardOnTop`, `getCardsOnTop` | `getItemOnTop`, `getItemsOnTop` |
| `getExtremePosition(true, $loc)` | `getMaxOrderInLocation` |
| `getCardsOfType`, `getCardsOfTypeInLocation` | `getItemsByFieldName(s)` |
| `shuffle` | `shuffle` |
| `autoreshuffle`, `autoreshuffle_custom`, `autoreshuffle_trigger` | `ItemLocation(autoReshuffleFrom:, autoReshuffleCallback:)` / `ItemLocation::getDefaults()` |

---

## 8. PHP unit testing

Unit tests run pieces of the game's PHP **locally**, without a Studio table. Best targets: legal-move computation, scoring, special rules; functions that take plain values or a fixed position and return a result. They do not replace playing the game in Studio, which is still needed for DB changes, state transitions, notifications and UI.

### 8.1 Setup

Requirements: Composer and PHP CLI. The official example uses PHPUnit 13, which needs **PHP 8.4+** locally (`php --version`).

```bash
# in the game project root
composer require --dev phpunit/phpunit:^13
```

`.gitignore` additions:

```
/vendor/
/.phpunit.cache/
```

Commit `composer.json`, `composer.lock`, tests and config (others then run `composer install`). If the project syncs with the VS Code SFTP extension, add `vendor` and `.*` to the `ignore` array of `.vscode/sftp.json` so they are not uploaded to Studio.

`composer.json`: add a PSR-4 autoload entry next to `require-dev`, then run `composer dump-autoload`.

```json
"autoload": {
    "psr-4": { "Bga\\Games\\MyGame\\": "modules/php/" }
}
```

`phpunit.xml.dist` in the project root (found automatically by the runner):

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="tests/bootstrap.php"
         colors="true"
         cacheDirectory=".phpunit.cache"
         failOnWarning="true"
         failOnRisky="true">
    <testsuites>
        <testsuite name="Game">
            <directory>tests</directory>
        </testsuite>
    </testsuites>
</phpunit>
```

`tests/bootstrap.php` loads your framework stand-ins **before** the autoloader:

```php
<?php
declare(strict_types=1);

require_once __DIR__ . '/stubs/BgaFrameworkStubs.php';
require_once __DIR__ . '/../vendor/autoload.php';
```

### 8.2 What is mocked

Nothing is provided by BGA: **the framework is not available locally**, so you write minimal substitutes ("stubs") for exactly the framework classes your tested code touches, in the framework's own namespaces.

Official example stub: `Bga\GameFramework\Helpers\Collection` as a subclass of `\ArrayObject` implementing only what the rules use. The real `Collection` (confirmed against `_ide_helper.php`; signatures in [api-signatures.md](api-signatures.md) section A15) declares: `keys`, `values`, `all`, `isEmpty`, `first`, `last`, `random`, `has`, `contains`, `add`, `merge`, `diff`, `pluck`, `find`, `findKey`, `count(?callable $fn = null)`, `some`, `every`, `map`, `reduce`, `filter`, `slice`, `take`, `sort`, `where`, `countWhere`, `whereNot`, `whereNull`, `sortBy`, `groupBy`, `update`. Every transforming method returns a **new** collection. The methods the example stub implements:

| Method | Stub behaviour |
|---|---|
| `find(callable $fn): mixed` | First value for which `$fn($value, $key)` is truthy, else `null`. |
| `add(mixed $obj, ?int $id = null): Collection` | Returns a **new** collection with `$obj` stored under `$id ?? $obj->id`. |
| `merge(Collection $arr): Collection` | Returns a new collection, keys (ids) preserved. |
| `isEmpty(): bool` | |
| `values(): array` | 0-based list. |
| array access, `count`, iteration | from `ArrayObject`; keyed by item id. |

Guidelines:

- Item classes with `#[Item]`/`#[ItemField]` need **no** stubs for the attributes: creating a plain `new Card()` never instantiates its attributes.
- Do not construct `Game` and do not call ItemManager in unit tests. Replace data loading with a fixed position; keep the rule/scoring methods untouched.
- To test a manager whose constructor wires framework services, subclass it anonymously in the test, override the constructor to skip that wiring and override the loader method to return a fixture. If you skip a constructor, initialise every property the tested code reads.
- When a tested class extends a framework class, PHP needs a declaration of the parent: add only those declarations, with compatible signatures.
- Unsupported framework operations in stubs should **throw**, not return plausible empty results.
- Keep stubs tiny: no fake database, no fake state machine.
- `createStub()` when a dependency only needs to return canned values; a mock when the interaction itself is what you assert (e.g. "extra time was given to the right player"). Doubles skip the dependency's constructor; configure every method the code calls. The class and its parents must still be loadable.

### 8.3 Example test

```php
<?php
declare(strict_types=1);

namespace Tests;

use Bga\GameFramework\Helpers\Collection;
use Bga\Games\MyGame\Board\BoardManager;
use Bga\Games\MyGame\Board\Disc;
use PHPUnit\Framework\TestCase;

final class BoardManagerTest extends TestCase
{
    public function testOpeningPositionHasFourMoves(): void
    {
        $board = $this->board([[4, 4, 1], [5, 5, 1], [4, 5, 2], [5, 4, 2]]);
        $manager = $this->manager($board);

        self::assertSame(
            [['x' => 3, 'y' => 5], ['x' => 4, 'y' => 6], ['x' => 5, 'y' => 3], ['x' => 6, 'y' => 4]],
            $manager->getPossibleMoves(1),
        );
    }

    public function testOccupiedCellFlipsNothing(): void
    {
        $board = $this->board([[2, 4, 1], [3, 4, 2], [4, 4, 2]]);
        self::assertTrue($this->manager($board)->getFlippedDiscs(4, 4, 1, $board)->isEmpty());
    }

    /** @param list<array{int,int,int}> $cells [x, y, side] */
    private function board(array $cells): Collection
    {
        $discs = [];
        foreach ($cells as $i => [$x, $y, $side]) {
            $d = new Disc();
            $d->id = $i + 1; $d->location = 'board'; $d->order = $i;
            $d->x = $x; $d->y = $y; $d->side = $side;
            $discs[$d->id] = $d;
        }
        return new Collection($discs);
    }

    private function manager(Collection $board): BoardManager
    {
        return new class ($board) extends BoardManager {
            public function __construct(private Collection $board) {}   // skip framework wiring
            public function getBoardDiscs(): Collection { return $this->board; }
        };
    }
}
```

(`BoardManager`, `Disc`, `getPossibleMoves`, `getFlippedDiscs`, `getBoardDiscs` are the Reversi tutorial's game classes, not framework API.)

### 8.4 Running

```bash
vendor/bin/phpunit                               # everything
vendor/bin/phpunit tests/BoardManagerTest.php    # one file
vendor/bin/phpunit --filter testOccupiedCellFlipsNothing
```

Optional npm alias (if the project already uses npm): add `"test:php": "vendor/bin/phpunit"` to `scripts`, then `npm run test:php`, `npm run test:php -- tests/BoardManagerTest.php`, `npm run test:php -- --filter name`. Front-end tests conventionally use `npm run test:frontend`.

On Windows shells use `vendor\bin\phpunit` (Composer generates a `.bat` wrapper); this is general Composer behaviour, not from the BGA docs.

Practice: add a regression test for every rule bug (reproduce position, see it fail, fix, keep). Edge cases worth covering: empty selection, board edge, tied scores, forced pass, game ending with spaces left.

Design implication for the game code: keep rule logic in classes/methods that take data as arguments (or load it through one overridable method) so it can be tested without the framework.

---

## 9. Legacy `Table` class inventory

The wiki's `Table` page is a reflection dump of the legacy base class (`APP_DbObject` > `Table`; legacy Deck also derives from `APP_DbObject`). With a correctly configured IDE helper it is unnecessary. Almost everything on it is covered by the modern `$this->bga->...` accessors and the main-game-logic docs. Items worth knowing because they still show up in old code or are not obviously replaced:

| Member | Note from the wiki |
|---|---|
| `initTable()` (protected) | Called by the framework before every action; unlike the constructor, the DB is usable. Limited use. |
| `stMakeEveryoneActive()` | Ready-made `st` method for a multi-active state that activates everyone. |
| `isSoloGame()` | True for a 1-player game or when all other players are AI. |
| `isAsync()` / `getAsyncTimeLimits()` | Turn-based check and its time limits. Modern: `tableOptions->isTurnBased()`. |
| `forceEndOfGame($reason)` / `forceAbandon()` | Force a game to be abandoned; suggested for alpha games when a schema change was not coded as an upgrade. |
| `onPlayerHasBeenZombified()` | Hook when a player becomes a zombie; rarely overridden, must call the parent, first-quitter vs later-quitter differ. |
| `onEndAjaxAction()` | Overridable hook before an action ends. |
| `getGameStateValue` / `setGameStateValue` / `incGameStateValue` / `setGameStateInitialValue` / `initGameStateLabels` | Legacy integer globals. Modern: `$this->bga->globals`, counters, `tableOptions`. |
| `initStat` / `getStat` / `setStat` / `incStat`; `getStatTypes` (reads `$stats_type` from `stats.inc.php`) | Legacy stats. `setStatForAllPlayers`: undocumented, unchecked, bad side effects: avoid. |
| `notifyAllPlayers` / `notifyPlayer` | Legacy notifications. Modern: `$this->bga->notify->all` / `->player`. |
| `getPlayerCount` | The wiki calls it deprecated; `_ide_helper.php` declares it as a plain alias of `getPlayersNumber` with no deprecation tag. Either is fine. |
| `createPrevPlayerTable` | "Do not use". |
| `undoSavepoint` / `undoRestorePoint` | Undo support (needs `db_undo_support`); `doUndoSavePoint` must not be called directly. |
| `storeLegacyData`, `storeLegacyTeamData`, `retrieveLegacyData`, `retrieveLegacyTeamData`, `removeLegacyData`, `removeLegacyTeamData` | Cross-table persistence for campaign games. Modern accessor: `$this->bga->legacy`. |
| DB helpers on `APP_DbObject`: `DbQuery`, `DbGetLastId`, `DbAffectedRow`, `escapeStringForDB`, `getCollectionFromDB`, `getNonEmptyCollectionFromDB`, `getDoubleKeyCollectionFromDB`, `getUniqueValueFromDB`, `getObjectFromDB`, `getNonEmptyObjectFromDB`, `getObjectListFromDB` | Raw SQL access for your own tables. |
| Logging: `debug`, `trace`, `warn`, `error`, `dump` | See the debugging docs. `watch` is a deprecated no-op. |
| Free functions: `bga_rand` (recommended randomness), `shuffle_with_keys` (shuffles in place keeping key/value pairs, returns nothing), `totranslate` / `clienttranslate` (translation **markers** that return their argument), global `_()` (main-site strings only; not for game code, differs from the class's own `_()` method) | |
| Do not call or override | `setTable`, `start`, `argGameEnd`, `stGameEnd`, `sendNotifications`, `checkReturnState`, `skipPlayersOutOfTime`, `getTimeLimits`, `checkAsyncActivePlayersChange`, `getFieldsListOfTable`, tutorial/tournament internals, `say` (chat). |

Risk the wiki page points at: accidentally defining a method on your Game class with the same name as one of these undocumented framework methods silently overrides it.

---

## 10. Unclear / verify (collected)

Settled against `_ide_helper.php` (2026-12-21; full index in [api-signatures.md](api-signatures.md)):

- Counter `set` / `inc` / `setAll`: `$message` is optional, default `new NotificationMessage()` (empty message: front end updated, no log line); `null` = no notification.
- `countChangeCallback` payload: `array<string, array{location: array<int, string|int|null>, count: int}>`, keyed by encoded location, each entry holding `location` parts and `count`. Both doc pages were describing the same shape.
- `Location` is `Bga\GameFramework\Components\ItemManager\Location`.
- `classNameResolver` is typed `callable(array<string, mixed>|null): class-string<T>|null`.
- Deck methods are fully typed in the stub (A17), and `Table::getNew(string $objectName)` is declared (deprecated; argument must be `'module.common.deck'`; replaced by `$this->bga->deckFactory->createDeck($tableName)`).
- The ItemManager method list in 2.4 matches the stub exactly (same names, parameters and defaults); return types are in api-signatures.md A14.

Still open:

- PlayerCounter `getMin()` / `getMax()`: configured bound or extreme current value (stub wording is only "the lowest/highest value").
- Arguments passed to `ItemLocation`'s `autoReshuffleCallback` are not documented (the stub types it as a bare `?callable`; the example in 2.5 uses a zero-argument closure).
- Exception class thrown for ItemManager "configuration exception".
- Whether `getItemOnTop`/`getItemsOnTop` can trigger auto-reshuffle is not stated for ItemManager (Deck explicitly does not).
- ItemManager's handling of a location registered with `randomPick` when using `getItemOnTop` (peek) is not described; treat peeks at a random-pick location as meaningless.
- `classNameResolver` row keys: documented as "a database row", so keys are DB column names (which equal property names unless `dbField` is set).

---

## 11. Sources

Official (current):

- https://doc.studio.boardgamearena.com/framework-documentation/back-end/libs/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/libs/itemmanager/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/libs/playercounter/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/libs/tablecounter/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/deck-factory/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/counter-factory/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/item-manager-factory/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/php-unit-testing/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-database-model/

Community wiki (older; may be outdated):

- https://en.doc.boardgamearena.com/Deck
- https://en.doc.boardgamearena.com/Table
