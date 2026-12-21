<?php
declare(strict_types=1);

namespace Bga\Games\HeartsJeffMlakar\Cards;

use Bga\GameFramework\Components\ItemManager\Item;
use Bga\GameFramework\Components\ItemManager\ItemField;
use Bga\GameFramework\Components\ItemManager\ItemFieldKind;

/**
 * A playing card. The ItemManager creates and owns the `Card` DB table (not in dbmodel.sql).
 *
 * Location is two-part here: `location` (deck / hand / played / captured / temporary) plus
 * `locationArg` (the player number the pile belongs to, or null for the deck).
 */
#[Item]
class Card
{
    #[ItemField(kind: ItemFieldKind::ID)]
    public int $id;

    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 0)]
    public string $location;

    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 1)]
    public int|null $locationArg;

    #[ItemField(kind: ItemFieldKind::ORDER)]
    public int $order;

    #[ItemField]
    public int $suit; // 1 spade, 2 heart, 3 club, 4 diamond (row order of img/cards.webp)

    #[ItemField]
    public int $value; // 2..10, 11 J, 12 Q, 13 K, 14 A
}
