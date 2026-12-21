<?php
declare(strict_types=1);

namespace Bga\Games\ReversiJeffMlakar\Board;

use Bga\GameFramework\Components\ItemManager\Item;
use Bga\GameFramework\Components\ItemManager\ItemField;
use Bga\GameFramework\Components\ItemManager\ItemFieldKind;

/**
 * One of the 64 discs. Persisted by the ItemManager in a `Disc` table it creates itself
 * (so this table must NOT be declared in dbmodel.sql).
 */
#[Item]
class Disc
{
    // The three fields every ItemManager item needs.
    #[ItemField(kind: ItemFieldKind::ID)]
    public int $id;
    #[ItemField(kind: ItemFieldKind::LOCATION)]
    public string $location;
    #[ItemField(kind: ItemFieldKind::ORDER)]
    public int $order;

    // Custom fields.
    #[ItemField]
    public int $side = 0; // 1 or 2 once placed; see Game::getPlayerDiscSide()
    #[ItemField]
    public ?int $x = null; // 1..8 once placed
    #[ItemField]
    public ?int $y = null; // 1..8 once placed
}
