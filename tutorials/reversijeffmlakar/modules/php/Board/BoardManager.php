<?php
declare(strict_types=1);

namespace Bga\Games\ReversiJeffMlakar\Board;

use Bga\GameFramework\Components\ItemManager\ItemLocation;
use Bga\GameFramework\Components\ItemManager\ItemManager;
use Bga\GameFramework\Helpers\Collection;
use Bga\Games\ReversiJeffMlakar\Game;

final class DiscLocation
{
    public const RESERVE = 'reserve';
    public const BOARD = 'board';

    private function __construct() {}
}

/**
 * All board rules and storage. Kept out of Game.php so the logic is testable on its own.
 * Loaded by the framework's PSR-4 autoloader: folder + file name must match namespace + class.
 */
class BoardManager
{
    public const SIZE = 8;

    /** @var ItemManager<Disc> */
    public ItemManager $items;

    private \Bga\GameFramework\Bga $bga;

    function __construct(
        protected Game $game,
    ) {
        $this->bga = $game->bga;

        $this->items = $this->bga->itemManagerFactory->createItemManager(
            Disc::class,
            locations: [
                new ItemLocation(DiscLocation::RESERVE),
                new ItemLocation(DiscLocation::BOARD),
            ],
        );
    }

    /** Create the DB table for the items, derived from the #[Item] class. Call once, in setupNewGame. */
    public function initDb(): void
    {
        $this->items->initDb();
    }

    /** Create the 64 discs and place the 4 starting ones. */
    public function setup(): void
    {
        $this->items->createItems([
            ['location' => DiscLocation::RESERVE, 'item_nbr' => self::SIZE * self::SIZE],
        ]);

        for ($x = 4; $x <= 5; $x++) {
            for ($y = 4; $y <= 5; $y++) {
                $disc = $this->items->pickItem(DiscLocation::RESERVE, DiscLocation::BOARD);
                $disc->side = $x === $y ? 1 : 2;
                $disc->x = $x;
                $disc->y = $y;
                $this->items->updateItem($disc); // changing the object alone does not persist it
            }
        }
    }

    /** @return Collection<Disc> discs on the board, keyed by disc id */
    public function getBoardDiscs(): Collection
    {
        return $this->items->getItemsInLocation(DiscLocation::BOARD);
    }

    /**
     * Discs that would be flipped by placing a disc of $side at ($x, $y).
     * Empty collection when the square is occupied or nothing is captured.
     *
     * @param Collection<Disc> $board
     * @return Collection<Disc>
     */
    public function getFlippedDiscs(int $x, int $y, int $side, Collection $board): Collection
    {
        if ($board->find(fn (Disc $disc) => $disc->x === $x && $disc->y === $y) !== null) {
            return new Collection();
        }

        $flipped = new Collection();
        $directions = [
            [-1, -1], [-1, 0], [-1, 1], [0, -1],
            [0, 1], [1, -1], [1, 0], [1, 1],
        ];

        foreach ($directions as [$dx, $dy]) {
            $cx = $x + $dx;
            $cy = $y + $dy;
            $line = new Collection();

            while ($cx >= 1 && $cx <= self::SIZE && $cy >= 1 && $cy <= self::SIZE) {
                $disc = $board->find(fn (Disc $d) => $d->x === $cx && $d->y === $cy);
                if ($disc === null) {
                    break; // gap: nothing captured in this direction
                }
                if ($disc->side === $side) {
                    $flipped = $flipped->merge($line); // line closed by our own disc
                    break;
                }
                $line = $line->add($disc);
                $cx += $dx;
                $cy += $dy;
            }
        }

        return $flipped;
    }

    /**
     * @return array<int, array{x: int, y: int}> legal squares for $side
     */
    public function getPossibleMoves(int $side): array
    {
        $result = [];
        $board = $this->getBoardDiscs();

        for ($x = 1; $x <= self::SIZE; $x++) {
            for ($y = 1; $y <= self::SIZE; $y++) {
                if (!$this->getFlippedDiscs($x, $y, $side, $board)->isEmpty()) {
                    $result[] = ['x' => $x, 'y' => $y];
                }
            }
        }

        return $result;
    }

    /**
     * Place a disc and flip the captured ones.
     *
     * @return array{0: Disc, 1: Collection<Disc>} the placed disc and the flipped discs
     */
    public function playDisc(int $x, int $y, int $side): array
    {
        $flippedDiscs = $this->getFlippedDiscs($x, $y, $side, $this->getBoardDiscs());
        foreach ($flippedDiscs as $flippedDisc) {
            $flippedDisc->side = $side;
        }
        $this->items->updateItems($flippedDiscs, ['side']);

        $disc = $this->items->pickItem(DiscLocation::RESERVE, DiscLocation::BOARD);
        $disc->side = $side;
        $disc->x = $x;
        $disc->y = $y;
        $this->items->updateItem($disc);

        return [$disc, $flippedDiscs];
    }
}
