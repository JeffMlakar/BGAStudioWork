<?php

declare(strict_types=1);

namespace Tests;

use Bga\GameFramework\Helpers\Collection;
use Bga\Games\ReversiJeffMlakar\Board\BoardManager;
use Bga\Games\ReversiJeffMlakar\Board\Disc;
use PHPUnit\Framework\TestCase;

final class BoardManagerTest extends TestCase
{
    /**
     * Checks that one move captures discs in several directions,
     * preserving the captured disc objects and their IDs.
     */
    public function testCapturesInSeveralDirections(): void
    {
        $board = $this->createBoard([
            [2, 2, 1], [2, 4, 1], [3, 3, 2],
            [3, 4, 2], [4, 5, 2], [4, 6, 1],
        ]);
        $manager = $this->createBoardManager($board);

        $flipped = $manager->getFlippedDiscs(4, 4, 1, $board);

        self::assertCount(3, $flipped);
        self::assertSame($board[3], $flipped[3]);
        self::assertSame($board[4], $flipped[4]);
        self::assertSame($board[5], $flipped[5]);
    }

    /**
     * Checks that opposing discs reaching the board edge are not captured
     * unless a disc of the playing side closes the line.
     */
    public function testDoesNotCaptureAnUnclosedLineAtTheEdge(): void
    {
        $board = $this->createBoard([[1, 1, 2], [2, 1, 2]]);
        $manager = $this->createBoardManager($board);

        self::assertTrue($manager->getFlippedDiscs(3, 1, 1, $board)->isEmpty());
    }

    /**
     * Checks that playing on an occupied cell returns no discs to flip,
     * even when an adjacent line would otherwise be captured.
     */
    public function testCannotPlayOnAnOccupiedCell(): void
    {
        $board = $this->createBoard([[2, 4, 1], [3, 4, 2], [4, 4, 2]]);
        $manager = $this->createBoardManager($board);

        self::assertTrue($manager->getFlippedDiscs(4, 4, 1, $board)->isEmpty());
    }

    /**
     * Checks that side 1 has exactly the four expected legal moves
     * from the initial four-disc position.
     */
    public function testPossibleMovesOnTheInitialBoard(): void
    {
        $board = $this->createBoard([
            [4, 4, 1], [5, 5, 1], [4, 5, 2], [5, 4, 2],
        ]);
        $manager = $this->createBoardManager($board);

        self::assertSame([
            ['x' => 3, 'y' => 5],
            ['x' => 4, 'y' => 6],
            ['x' => 5, 'y' => 3],
            ['x' => 6, 'y' => 4],
        ], $manager->getPossibleMoves(1));
    }

    /** Checks that a gap in the line stops the capture, even with an own disc further along. */
    public function testDoesNotCaptureAcrossAGap(): void
    {
        $board = $this->createBoard([[2, 1, 2], [4, 1, 1]]);
        $manager = $this->createBoardManager($board);

        self::assertTrue($manager->getFlippedDiscs(1, 1, 1, $board)->isEmpty());
    }

    /** Checks that a long line is captured whole, up to the closing disc on the far edge. */
    public function testCapturesAWholeRowUpToTheEdge(): void
    {
        $positions = [[8, 1, 1]];
        for ($x = 2; $x <= 7; $x++) {
            $positions[] = [$x, 1, 2];
        }
        $board = $this->createBoard($positions);
        $manager = $this->createBoardManager($board);

        self::assertCount(6, $manager->getFlippedDiscs(1, 1, 1, $board));
    }

    /**
     * Checks the forced pass: a side with no capturing move has no possible moves,
     * while the other side still has one (NextPlayer then skips the first side).
     */
    public function testASideWithNoCaptureHasNoPossibleMoves(): void
    {
        $board = $this->createBoard([[1, 1, 1], [2, 1, 2]]);
        $manager = $this->createBoardManager($board);

        self::assertSame([], $manager->getPossibleMoves(2));
        self::assertSame([['x' => 3, 'y' => 1]], $manager->getPossibleMoves(1));
    }

    /** Checks that nobody can move on a full board, which is how the game ends. */
    public function testNoPossibleMovesOnAFullBoard(): void
    {
        $positions = [];
        for ($x = 1; $x <= 8; $x++) {
            for ($y = 1; $y <= 8; $y++) {
                $positions[] = [$x, $y, ($x + $y) % 2 + 1];
            }
        }
        $manager = $this->createBoardManager($this->createBoard($positions));

        self::assertSame([], $manager->getPossibleMoves(1));
        self::assertSame([], $manager->getPossibleMoves(2));
    }

    /** @param list<array{int, int, int}> $positions Each entry is [x, y, side]. */
    private function createBoard(array $positions): Collection
    {
        $discs = [];
        foreach ($positions as $index => [$x, $y, $side]) {
            $disc = new Disc();
            $disc->id = $index + 1;
            $disc->location = 'board';
            $disc->order = $index;
            $disc->x = $x;
            $disc->y = $y;
            $disc->side = $side;
            $discs[$disc->id] = $disc;
        }

        return new Collection($discs);
    }

    private function createBoardManager(Collection $board): BoardManager
    {
        return new class ($board) extends BoardManager {
            public function __construct(private Collection $board)
            {
                // Skip framework initialization; these calculations only need the board.
            }

            public function getBoardDiscs(): Collection
            {
                return $this->board;
            }
        };
    }
}
