<?php
declare(strict_types=1);

namespace Bga\Games\HeartsJeffMlakar\Cards;

use Bga\GameFramework\Helpers\Collection;

/**
 * The rules of Hearts as pure functions: values in, values out, no database and no framework
 * services. CardManager calls these, and tests/RulesTest.php tests them without a Studio table.
 */
final class Rules
{
    public const SPADE = 1;
    public const HEART = 2;
    public const CLUB = 3;
    public const DIAMOND = 4;

    public const QUEEN = 12;
    public const QUEEN_OF_SPADES_POINTS = 13;

    /**
     * Low cards left out of the deck so that it deals evenly, by player count (suit => values).
     * The official tutorial only supports 4 players; this is the usual Hearts rule for the others.
     */
    public const REMOVED_CARDS = [
        3 => [self::DIAMOND => [2]],
        4 => [],
        5 => [self::DIAMOND => [2], self::CLUB => [2]],
        6 => [self::DIAMOND => [2, 3], self::CLUB => [2, 3]],
    ];

    private function __construct() {}

    /**
     * The suit and value of every card used with this many players.
     *
     * @return list<array{suit: int, value: int}>
     */
    public static function deckCards(int $playerCount): array
    {
        $removed = self::REMOVED_CARDS[$playerCount] ?? [];

        $cards = [];
        foreach ([self::SPADE, self::HEART, self::CLUB, self::DIAMOND] as $suit) {
            for ($value = 2; $value <= 14; $value++) {
                if (!in_array($value, $removed[$suit] ?? [], true)) {
                    $cards[] = ['suit' => $suit, 'value' => $value];
                }
            }
        }

        return $cards;
    }

    /**
     * Cards that may be played from a hand: the led suit must be followed when possible.
     *
     * @param Collection<Card> $hand
     * @param int|null $trickSuit suit led in the current trick, null when leading
     * @return Collection<Card>
     */
    public static function playableCards(Collection $hand, ?int $trickSuit): Collection
    {
        if ($trickSuit === null) {
            return $hand;
        }

        $sameSuit = $hand->filter(fn (Card $card) => $card->suit === $trickSuit);

        return $sameSuit->isEmpty() ? $hand : $sameSuit;
    }

    /**
     * The card that captures a trick: the highest card of the led suit.
     *
     * @param iterable<Card> $cards
     * @return Card|null null when no card of the led suit is present
     */
    public static function trickWinner(iterable $cards, ?int $trickSuit): ?Card
    {
        $winner = null;
        foreach ($cards as $card) {
            if ($card->suit === $trickSuit && ($winner === null || $card->value > $winner->value)) {
                $winner = $card;
            }
        }

        return $winner;
    }

    /**
     * Penalty content of a set of cards: 1 point per heart, 13 for the queen of spades.
     *
     * @param iterable<Card> $cards
     * @return array{hearts: int, queens: int, points: int}
     */
    public static function trickPoints(iterable $cards): array
    {
        $hearts = 0;
        $queens = 0;
        foreach ($cards as $card) {
            if ($card->suit === self::HEART) {
                $hearts++;
            } elseif ($card->suit === self::SPADE && $card->value === self::QUEEN) {
                $queens++;
            }
        }

        return ['hearts' => $hearts, 'queens' => $queens, 'points' => $hearts + $queens * self::QUEEN_OF_SPADES_POINTS];
    }

    /**
     * The lowest club among the cards; its holder leads the first trick of a round.
     *
     * @param iterable<Card> $cards
     */
    public static function lowestClub(iterable $cards): ?Card
    {
        $lowest = null;
        foreach ($cards as $card) {
            if ($card->suit === self::CLUB && ($lowest === null || $card->value < $lowest->value)) {
                $lowest = $card;
            }
        }

        return $lowest;
    }
}
