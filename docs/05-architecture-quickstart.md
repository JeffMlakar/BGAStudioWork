# 5. Architecture quick start

The smallest set of ideas and code needed to write a game. Every snippet is taken from, or
consistent with, the two working tutorials in `tutorials/`. For exact signatures see
[reference/api-signatures.md](reference/api-signatures.md).

## Design order

1. **State graph.** List who decides what, in what order. Each decision point is a state.
2. **Data.** What must survive between requests: pieces and where they are (ItemManager), scores
   (framework), a few scalars (globals or counters).
3. **Visibility.** For each piece of data: who may see it.
4. **Then code**: setup, one state at a time (server, then client), scoring, end of game.

## Player ids and player numbers

A player has an **id** (the BGA account, a large integer such as 2340672) and a **no** (seat
1..N in turn order). Mixing them up is a classic bug. Pick one for your own data and stick to it.
Both tutorials use numbers and say so once in the constructor:

```php
$this->bga->playerScore->setUseNo(true);
$this->bga->playerStats->setUseNo(true);
$this->bga->notify->setUseNo(true);
```

Framework calls that still want an id get `$this->game->getPlayerIdByNo($no)`.

## Game.php

```php
namespace Bga\Games\MyGame;          // the project name in CamelCase, as generated

class Game extends \Bga\GameFramework\Table
{
    public function __construct()
    {
        parent::__construct();
        // setUseNo lines, alwaysMergePrivate, managers, notification decorators
        $this->bga->notify->alwaysMergePrivate();
        $this->cardManager = new CardManager($this);
    }

    // Called once per table. Create everything, return the first state.
    protected function setupNewGame($players, $options = [])
    {
        $this->cardManager->initDb();
        // ... keep the skeleton's block that inserts the players ...
        $this->bga->playerStats->init(['someStat'], 0);
        $this->cardManager->setup();
        return PlayCard::class;
    }

    // Everything one viewer needs to draw the table. $currentPlayerNo is null for a spectator.
    protected function getAllDatas(?int $currentPlayerNo): array
    {
        $result = ['players' => /* id + no per player, see tutorials */];
        if ($currentPlayerNo !== null) {
            $result['hand'] = $this->cardManager->getPlayerHand($currentPlayerNo)->values();
        }
        $result['playedCards'] = $this->cardManager->getPlayedCards()->values();
        return $result;
    }

    // 0..100, read-only.
    public function getGameProgression()
    {
        return (int) min(100, round($this->bga->playerScore->getMax() * 100 / self::END_SCORE));
    }
}
```

Parameters such as `$currentPlayerNo`, `$activePlayerNo`, `$currentPlayerId`, `$activePlayerId`
are **injected by name**: declare one and the framework fills it in.

## A state class

One file per state in `modules/php/States/`. The class name is the state name on the client.

```php
class PlayCard extends GameState
{
    function __construct(protected Game $game)
    {
        parent::__construct($game, id: 10, type: StateType::ACTIVE_PLAYER);
    }

    // What the client needs to offer choices. Top level is public; _private is per viewer.
    public function getArgs(int $activePlayerNo): array
    {
        return ['_private' => [$activePlayerNo => [
            'playableCards' => $this->game->cardManager->getPlayableCards($activePlayerNo)->values(),
        ]]];
    }

    #[PossibleAction]
    public function actPlayCard(int $id, int $activePlayerNo)
    {
        // 1. validate against a fresh computation, never against what the client claims
        $card = $this->game->cardManager->getPlayableCards($activePlayerNo)
            ->find(fn ($c) => $c->id === $id);
        if (!$card) {
            throw new UserException(clienttranslate('Impossible move'));
        }
        // 2. change the database
        $this->game->cardManager->playCard($activePlayerNo, $card);
        // 3. tell the clients
        $this->bga->notify->all('playedCard', clienttranslate('${player_name} plays a ${card_name}'),
            ['playerNo' => $activePlayerNo, 'card' => $card]);
        // 4. the return value is the next state
        return NextPlayer::class;
    }

    // What to do for a player who left. Reuse the real action.
    function zombie(int $playerNo)
    {
        $choice = $this->getRandomZombieChoice(
            $this->game->cardManager->getPlayableCards($playerNo)->values());
        return $this->actPlayCard($choice->id, $playerNo);
    }
}
```

| `StateType` | Meaning | Typical content |
|---|---|---|
| `ACTIVE_PLAYER` | One player decides | `getArgs`, `act*`, `zombie` |
| `MULTIPLE_ACTIVE_PLAYER` | Several decide at once | `onEnteringState` activates players; actions use `$currentPlayerNo`; `setPlayerNonMultiactive(id, fn() => next)` |
| `GAME` | Nobody decides; the server works | `onEnteringState` does bookkeeping and returns the next state |

State ids: any positive integer except 1 (framework setup) and 99 (framework end). The skeleton's
`EndScore` sample uses 98. Never change an id after release.

Ending the game: the last `GAME` state returns a result object.

```php
return GameResult::individualRanking(reverseScore: true);   // lowest score wins
```

Typical turn cycle: `PlayerTurn (ACTIVE_PLAYER)` → `NextPlayer (GAME)`, which calls
`$this->game->activeNextPlayer()` and returns either `PlayerTurn::class`, an end-of-round state,
or the end-score state.

## Storing pieces: ItemManager

Declare a class; the framework creates and manages its table. Do **not** add that table to
`dbmodel.sql`.

```php
#[Item]
class Card
{
    #[ItemField(kind: ItemFieldKind::ID)]                         public int $id;
    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 0)] public string $location;
    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 1)] public int|null $locationArg;
    #[ItemField(kind: ItemFieldKind::ORDER)]                      public int $order;
    #[ItemField]                                                  public int $suit;
    #[ItemField]                                                  public int $value;
}

$this->items = $this->bga->itemManagerFactory->createItemManager(Card::class, locations: [
    new ItemLocation('deck'), new ItemLocation('hand'), new ItemLocation('played'),
]);
```

Then `createItems`, `shuffle`, `pickItems`, `moveItem`, `moveItems`, `getItemsInLocation`,
`countItemsInLocation`, `updateItem`. Results are `Collection` objects (`filter`, `find`, `map`,
`pluck`, `count`); call `->values()` before sending one to the client. Full method list:
[reference/backend-libs.md](reference/backend-libs.md) section 2.

Other storage:

| Need | Use |
|---|---|
| Score, tie-breaker | `$this->bga->playerScore`, `playerScoreAux` |
| A per-player or table number shown in the UI | `counterFactory` (PlayerCounter / TableCounter) |
| A scalar (current round, led suit) | `$this->bga->globals->get/set/delete` |
| A fixed grid or anything relational | your own table in `dbmodel.sql` (Reversi's board) |
| Static card or tile definitions | PHP constants or a material file, not the database |

## Notifications and hidden information

```php
$this->bga->notify->all('name', clienttranslate('log text with ${player_name}'), [...]);   // everyone
$this->bga->notify->player($playerNo, 'name', clienttranslate('...'), [...]);              // one player
$this->bga->notify->all('dealtCards', clienttranslate('A new round starts'), [
    '_private' => [1 => ['hand' => ...], 2 => ['hand' => ...]],   // each player gets only their part
]);
```

With `alwaysMergePrivate()` the private part arrives merged into the args, so the client reads
`args.hand` and must cope with it being absent (other players, spectators). The same `_private`
key works in `getArgs`.

Log text must be a literal string inside `clienttranslate('...')` with `${placeholders}`, or it
cannot be translated. A decorator can fill in common placeholders such as `player_name` centrally
(see either tutorial's constructor).

## Game.js

```js
const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
const BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');

class PlayCard {                               // same name as the PHP state class
    constructor(game, bga) { this.game = game; this.bga = bga; }

    onEnteringState(args, isCurrentPlayerActive) {
        this.bga.statusBar.setTitle(isCurrentPlayerActive ?
            _('${you} must play a card') : _('${actplayer} must play a card'));
        if (isCurrentPlayerActive) {
            this.game.playerHand.setSelectionMode('single', args.playableCards);
        }
    }
    onLeavingState(args, isCurrentPlayerActive) { /* remove highlights and handlers */ }

    onPlayCard(card) {
        this.bga.actions.performAction('actPlayCard', { id: card.id });
    }
}

export class Game {
    constructor(bga) {
        this.bga = bga;
        this.bga.states.register('PlayCard', new PlayCard(this, bga));
    }

    setup(gamedatas) {                         // build the whole table from getAllDatas
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `<div id="table"></div>`);
        // ... create stocks, add gamedatas.hand, gamedatas.playedCards ...
        this.bga.notifications.setupPromiseNotifications();
    }

    async notif_playedCard(args) {             // wired automatically by name
        await this.playedCards[args.playerNo].addCard(args.card);
    }
}
```

- Status-bar buttons: `this.bga.statusBar.addActionButton(_('Pass'), () => this.bga.actions.performAction('actPass'))`.
- In a multi-active state use `onPlayerActivationChange(args, isCurrentPlayerActive)` instead of
  `onEnteringState`, because players go inactive one by one while the state stays the same.
- A notification handler that returns a promise holds the queue until its animation finishes.
- Client text uses `_('...')`; server text uses `clienttranslate('...')`.
- For cards, tiles and card-like tokens use `bga-cards` (HandStock, LineStock, SlotStock,
  VoidStock and more). For dice use `bga-dice`. See
  [reference/frontend-libs-api.md](reference/frontend-libs-api.md).

## Configuration files

```jsonc
// gameoptions.jsonc: ids 100-199, never change an id after release
{ "101": { "name": "Passing cards variant",
           "values": { "0": { "name": "Disabled" }, "1": { "name": "Enabled", "tmdisplay": "Passing cards variant" } },
           "default": 1 } }
```

```jsonc
// stats.jsonc: ids from 10 upward; "table" and "player" sections
{ "table":  { "rounds": { "id": 10, "name": "Number of rounds", "type": "int" } },
  "player": { "getHeart": { "id": 11, "name": "Captured Heart cards", "type": "int" } } }
```

Read an option with `$this->bga->tableOptions->get(101)`. Initialise statistics in `setupNewGame`
and bump them with `$this->bga->playerStats->inc('getHeart', 1, $playerNo)`.

`gameinfos.jsonc` holds the player counts, colours and game name. Details for all four files:
[reference/backend-config.md](reference/backend-config.md).

## Rules that are easy to break

| Rule | Why |
|---|---|
| Validate every action on the server from fresh data | Clients can be forged |
| Keep rule calculations in functions that take data and return data | They can then be unit tested without Studio |
| Never mutate in `getArgs`, `getAllDatas`, `getGameProgression` | They run on every reload |
| Never read "current player" in `onEnteringState` or `zombie` | There is no requesting browser there |
| Every state with a player needs a working `zombie` | Otherwise a quitter blocks the table, and the toolbar's auto-play does nothing |
| No hidden data in public args, `getAllDatas` or public notifications | Anyone can read their own browser's data |
| Do not rename option ids, stat ids or DB columns after release | Running tables and history depend on them |
| Throw `UserException` for player mistakes, `SystemException` for impossible situations | The first shows a friendly message, the second logs a bug |
