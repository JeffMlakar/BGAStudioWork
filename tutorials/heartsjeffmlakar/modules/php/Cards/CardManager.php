<?php
declare(strict_types=1);

namespace Bga\Games\HeartsJeffMlakar\Cards;

use Bga\GameFramework\Components\ItemManager\ItemLocation;
use Bga\GameFramework\Components\ItemManager\ItemManager;
use Bga\GameFramework\Helpers\Collection;
use Bga\GameFramework\SystemException;
use Bga\Games\HeartsJeffMlakar\Game;

/** Key of the `globals` entry holding the suit led in the current trick (absent = no card played yet). */
const TRICK_SUIT = 'TrickSuit';

const SUIT_SPADE = 1;
const SUIT_HEART = 2;
const SUIT_CLUB = 3;
const SUIT_DIAMOND = 4;

final class CardLocation
{
    public const DECK = 'deck';
    public const HAND = 'hand';           // + player no
    public const PLAYED = 'played';       // + player no: the card in front of a player for the current trick
    public const CAPTURED = 'captured';   // + player no: tricks won this round
    public const TEMPORARY = 'temporary'; // + player no: cards passed to that player, not yet picked up

    private function __construct() {}
}

class CardManager
{
    /** @var ItemManager<Card> */
    public ItemManager $items;

    private \Bga\GameFramework\Bga $bga;

    function __construct(
        protected Game $game,
    ) {
        $this->bga = $game->bga;

        // Every location must be registered before it is used.
        $this->items = $this->bga->itemManagerFactory->createItemManager(
            Card::class,
            locations: [
                new ItemLocation(CardLocation::DECK),
                new ItemLocation(CardLocation::HAND),
                new ItemLocation(CardLocation::PLAYED),
                new ItemLocation(CardLocation::CAPTURED),
                new ItemLocation(CardLocation::TEMPORARY),
            ],
        );
    }

    public function initDb(): void
    {
        $this->items->initDb();
    }

    /**
     * Low cards left out of the deck so that it deals evenly, by player count (suit => values).
     * The official tutorial only supports 4 players; this is the usual Hearts rule for the others.
     */
    public const REMOVED_CARDS = [
        3 => [SUIT_DIAMOND => [2]],
        4 => [],
        5 => [SUIT_DIAMOND => [2], SUIT_CLUB => [2]],
        6 => [SUIT_DIAMOND => [2, 3], SUIT_CLUB => [2, 3]],
    ];

    /** Create the cards (52 minus the ones removed for this player count), shuffled, in the deck. */
    public function setup(): void
    {
        $removed = self::REMOVED_CARDS[count($this->getPlayerNos())] ?? [];

        $cards = [];
        foreach ([SUIT_SPADE, SUIT_HEART, SUIT_CLUB, SUIT_DIAMOND] as $suit) {
            for ($value = 2; $value <= 14; $value++) {
                if (in_array($value, $removed[$suit] ?? [], true)) {
                    continue;
                }
                $cards[] = ['location' => CardLocation::DECK, 'suit' => $suit, 'value' => $value];
            }
        }

        $this->items->createItems($cards);
        $this->items->shuffle(CardLocation::DECK);
    }

    /** @return int[] player numbers, in table order */
    private function getPlayerNos(): array
    {
        return array_values(array_map(fn ($player) => (int)$player['player_no'], $this->game->loadPlayersBasicInfos()));
    }

    /**
     * Deal the whole deck and activate the owner of the 2 of clubs.
     *
     * @return array<int, Collection<Card>> new hands keyed by player number
     */
    public function dealCards(): array
    {
        $playerNos = $this->getPlayerNos();
        $cardsPerPlayer = intdiv($this->items->countItemsInLocation(CardLocation::DECK), count($playerNos));

        $dealtCards = [];
        foreach ($playerNos as $playerNo) {
            $dealtCards[$playerNo] = $this->items->pickItems($cardsPerPlayer, [CardLocation::DECK], [CardLocation::HAND, $playerNo]);
        }

        $this->bga->tableStats->inc('rounds', 1);
        $this->activateRoundFirstPlayer();

        return $dealtCards;
    }

    /** Put every card back in the deck and shuffle, for the next round. */
    public function resetDeck(): void
    {
        $this->items->moveAllItemsInLocation(null, CardLocation::DECK);
        $this->items->shuffle(CardLocation::DECK);
    }

    /** The holder of the 2 of clubs leads the first trick. */
    private function activateRoundFirstPlayer(): void
    {
        // The lowest club in play leads: the 2, or a higher one when low clubs were removed.
        $firstPlayerCard = null;
        foreach ($this->items->getItemsInLocation(CardLocation::HAND) as $card) {
            if ($card->suit === SUIT_CLUB && ($firstPlayerCard === null || $card->value < $firstPlayerCard->value)) {
                $firstPlayerCard = $card;
            }
        }
        $this->game->gamestate->changeActivePlayer($this->game->getPlayerIdByNo($firstPlayerCard->locationArg));
    }

    /** @return Collection<Card> */
    public function getPlayerHand(int $playerNo): Collection
    {
        return $this->items->getItemsInLocation([CardLocation::HAND, $playerNo]);
    }

    /** @return Collection<Card> cards on the table for the current trick (all players) */
    public function getPlayedCards(): Collection
    {
        return $this->items->getItemsInLocation([CardLocation::PLAYED]);
    }

    /**
     * Cards the player may play now: must follow the led suit when possible.
     *
     * @return Collection<Card>
     */
    public function getPlayableCards(int $playerNo): Collection
    {
        $currentTrickSuit = $this->bga->globals->get(TRICK_SUIT, null);
        $hand = $this->getPlayerHand($playerNo);

        $playableCards = $hand->filter(fn ($card) => $currentTrickSuit === null || $card->suit === $currentTrickSuit);

        return $playableCards->isEmpty() ? $hand : $playableCards;
    }

    public function playCard(int $playerNo, Card $card): void
    {
        $this->items->moveItem($card, [CardLocation::PLAYED, $playerNo]);

        if ($this->bga->globals->get(TRICK_SUIT, null) === null) {
            $this->bga->globals->set(TRICK_SUIT, $card->suit);
        }
    }

    /**
     * Resolve the trick: the highest card of the led suit captures it and its owner leads next.
     *
     * @return array{int, int} winner's player number and the penalty points in the trick
     */
    public function endTrick(): array
    {
        $cards = $this->getPlayedCards();
        $trickSuit = $this->bga->globals->get(TRICK_SUIT, null);
        $winnerCard = null;
        $capturedHeartCount = 0;
        $capturedQueenOfSpadesCount = 0;

        foreach ($cards as $card) {
            if ($card->suit === $trickSuit && ($winnerCard === null || $card->value > $winnerCard->value)) {
                $winnerCard = $card;
            }

            if ($card->suit === SUIT_HEART) {
                $capturedHeartCount++;
            } elseif ($card->suit === SUIT_SPADE && $card->value === 12) {
                $capturedQueenOfSpadesCount++;
            }
        }

        if ($winnerCard === null) {
            throw new SystemException('Cannot end a trick without a card of the led suit and its player.');
        }

        $playerNo = $winnerCard->locationArg;
        $this->items->moveItems($cards, [CardLocation::CAPTURED, $playerNo]);
        $this->bga->globals->delete(TRICK_SUIT);
        $this->game->gamestate->changeActivePlayer($this->game->getPlayerIdByNo($playerNo));

        $points = $capturedQueenOfSpadesCount * 13 + $capturedHeartCount;
        if ($points === 0) {
            $this->bga->playerStats->inc('getNoPoints', 1, $playerNo);
        } else {
            $this->bga->playerStats->inc('getQueenOfSpades', $capturedQueenOfSpadesCount, $playerNo);
            $this->bga->playerStats->inc('getHeart', $capturedHeartCount, $playerNo);
        }

        return [$playerNo, $points];
    }

    /**
     * Passing variant: set the chosen cards aside, face down, for the receiving player.
     *
     * @param Collection<Card> $cards
     */
    public function moveCardsToTemporary(Collection $cards, int $forPlayerNo): void
    {
        $this->items->moveItems($cards, [CardLocation::TEMPORARY, $forPlayerNo]);
    }

    /**
     * Passing variant: everyone picks up the cards passed to them.
     *
     * @return array<int, Collection<Card>> received cards keyed by player number
     */
    public function passTemporaryCards(): array
    {
        $passedCards = [];
        foreach ($this->getPlayerNos() as $playerNo) {
            $temporaryCards = $this->items->getItemsInLocation([CardLocation::TEMPORARY, $playerNo]);
            $this->items->moveItems($temporaryCards, [CardLocation::HAND, $playerNo]);
            $passedCards[$playerNo] = $temporaryCards;
        }

        // The 2 of clubs may have changed hands.
        $this->activateRoundFirstPlayer();

        return $passedCards;
    }
}
