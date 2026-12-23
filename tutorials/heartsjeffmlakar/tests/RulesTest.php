<?php

declare(strict_types=1);

namespace Tests;

use Bga\GameFramework\Helpers\Collection;
use Bga\Games\HeartsJeffMlakar\Cards\Card;
use Bga\Games\HeartsJeffMlakar\Cards\Rules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RulesTest extends TestCase
{
    /** Checks that the deck always deals evenly and has the right size for each player count. */
    #[DataProvider('playerCounts')]
    public function testDeckDealsEvenly(int $playerCount, int $expectedCards): void
    {
        $cards = Rules::deckCards($playerCount);

        self::assertCount($expectedCards, $cards);
        self::assertSame(0, count($cards) % $playerCount);
        self::assertCount($expectedCards, array_unique($cards, SORT_REGULAR), 'no duplicate cards');
    }

    /** @return array<string, array{int, int}> */
    public static function playerCounts(): array
    {
        return [
            '3 players' => [3, 51],
            '4 players' => [4, 52],
            '5 players' => [5, 50],
            '6 players' => [6, 48],
        ];
    }

    /** Checks that removing cards never changes the 26 penalty points of a round. */
    #[DataProvider('playerCounts')]
    public function testEveryDeckHoldsTwentySixPoints(int $playerCount, int $expectedCards): void
    {
        $cards = array_map(
            fn (array $c) => $this->card($c['suit'], $c['value']),
            Rules::deckCards($playerCount),
        );

        self::assertCount($expectedCards, $cards);
        self::assertSame(26, Rules::trickPoints($cards)['points']);
    }

    /** Checks that a club always remains to lead the round, and which one it is. */
    public function testLowestClubInPlayDependsOnPlayerCount(): void
    {
        $lowest = fn (int $players) => Rules::lowestClub(array_map(
            fn (array $c) => $this->card($c['suit'], $c['value']),
            Rules::deckCards($players),
        ))->value;

        self::assertSame(2, $lowest(3));
        self::assertSame(2, $lowest(4));
        self::assertSame(3, $lowest(5));
        self::assertSame(4, $lowest(6));
    }

    /** Checks that no club among the cards gives null rather than a wrong card. */
    public function testLowestClubIsNullWithoutClubs(): void
    {
        self::assertNull(Rules::lowestClub([$this->card(Rules::HEART, 2), $this->card(Rules::SPADE, 14)]));
    }

    /** Checks that the player leading a trick may play anything. */
    public function testAnyCardIsPlayableWhenLeading(): void
    {
        $hand = $this->hand([[Rules::SPADE, 5], [Rules::HEART, 9], [Rules::CLUB, 2]]);

        self::assertCount(3, Rules::playableCards($hand, null));
    }

    /** Checks that the led suit must be followed, keeping the original card objects and ids. */
    public function testMustFollowTheLedSuit(): void
    {
        $hand = $this->hand([[Rules::SPADE, 5], [Rules::HEART, 9], [Rules::SPADE, 12], [Rules::CLUB, 2]]);

        $playable = Rules::playableCards($hand, Rules::SPADE);

        self::assertSame([1, 3], array_keys($playable->getArrayCopy()));
        self::assertSame($hand[3], $playable[3]);
    }

    /** Checks that a player with no card of the led suit may play any card. */
    public function testAnyCardIsPlayableWhenVoidInTheLedSuit(): void
    {
        $hand = $this->hand([[Rules::SPADE, 5], [Rules::HEART, 9]]);

        self::assertCount(2, Rules::playableCards($hand, Rules::DIAMOND));
    }

    /** Checks that the highest card of the led suit wins, whatever higher off-suit cards are played. */
    public function testHighestCardOfTheLedSuitWinsTheTrick(): void
    {
        $cards = [
            $this->card(Rules::CLUB, 9, playerNo: 1),
            $this->card(Rules::HEART, 14, playerNo: 2),
            $this->card(Rules::CLUB, 11, playerNo: 3),
            $this->card(Rules::SPADE, 12, playerNo: 4),
        ];

        $winner = Rules::trickWinner($cards, Rules::CLUB);

        self::assertSame(3, $winner->locationArg);
        self::assertSame(11, $winner->value);
    }

    /** Checks that a trick with no card of the led suit has no winner (the caller treats it as a bug). */
    public function testNoWinnerWithoutACardOfTheLedSuit(): void
    {
        self::assertNull(Rules::trickWinner([$this->card(Rules::HEART, 14)], Rules::CLUB));
        self::assertNull(Rules::trickWinner([], null));
    }

    /** Checks the scoring: 1 per heart, 13 for the queen of spades, nothing for anything else. */
    public function testTrickPoints(): void
    {
        self::assertSame(
            ['hearts' => 0, 'queens' => 0, 'points' => 0],
            Rules::trickPoints([$this->card(Rules::SPADE, 13), $this->card(Rules::CLUB, 12), $this->card(Rules::DIAMOND, 12)]),
        );
        self::assertSame(
            ['hearts' => 2, 'queens' => 1, 'points' => 15],
            Rules::trickPoints([$this->card(Rules::HEART, 2), $this->card(Rules::HEART, 14), $this->card(Rules::SPADE, 12)]),
        );
    }

    private function card(int $suit, int $value, ?int $playerNo = null, int $id = 0): Card
    {
        $card = new Card();
        $card->id = $id;
        $card->location = 'hand';
        $card->locationArg = $playerNo;
        $card->order = 0;
        $card->suit = $suit;
        $card->value = $value;

        return $card;
    }

    /** @param list<array{int, int}> $cards [suit, value] pairs; ids are 1, 2, 3... */
    private function hand(array $cards): Collection
    {
        $hand = [];
        foreach ($cards as $index => [$suit, $value]) {
            $hand[$index + 1] = $this->card($suit, $value, playerNo: 1, id: $index + 1);
        }

        return new Collection($hand);
    }
}
