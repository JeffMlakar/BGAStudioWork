<?php
declare(strict_types=1);

namespace Bga\Games\HeartsJeffMlakar\States;

use Bga\GameFramework\Actions\Types\IntArrayParam;
use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\HeartsJeffMlakar\Game;

/**
 * Passing variant: everybody simultaneously chooses 3 cards for the player on their left.
 *
 * In a MULTIPLE_ACTIVE_PLAYER state there is no "active player": use $currentPlayerNo (the player
 * who sent the request), never $activePlayerNo.
 */
class GiveCards extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 5,
            type: StateType::MULTIPLE_ACTIVE_PLAYER,
        );
    }

    public function onEnteringState()
    {
        $this->gamestate->setAllPlayersMultiactive();
    }

    #[PossibleAction]
    function actGiveCards(#[IntArrayParam] array $ids, int $currentPlayerNo)
    {
        $cards = $this->game->cardManager->getPlayerHand($currentPlayerNo)->filter(fn ($card) => in_array($card->id, $ids));
        if (count($ids) !== 3 || count($cards) !== 3) {
            throw new UserException(clienttranslate("You must choose exactly 3 cards from your hand"));
        }

        $nextPlayer = $this->game->getPlayerNoAfter($currentPlayerNo);

        $this->game->cardManager->moveCardsToTemporary($cards, $nextPlayer);

        // Private notification: only this player sees which cards left their hand.
        $this->bga->notify->player($currentPlayerNo, "giveCards", clienttranslate('You passed 3 cards to ${player_name}'), [
            'player_name' => $this->game->getPlayerNameByNo($nextPlayer),
            'cards' => $cards->values(),
            'toPlayer' => $nextPlayer,
        ]);

        // Deactivate this player. When nobody is active any more, takeCards() runs and its return
        // value is the next state.
        $this->gamestate->setPlayerNonMultiactive($this->game->getPlayerIdByNo($currentPlayerNo), fn () => $this->takeCards());
    }

    function takeCards()
    {
        $passedCards = $this->game->cardManager->passTemporaryCards();

        $private = [];
        foreach ($passedCards as $playerNo => $newCards) {
            $private[$playerNo] = [
                'hand' => $newCards->values(),
            ];
        }
        $this->bga->notify->all("dealtCards", clienttranslate('Passed cards are distributed'), [
            '_private' => $private,
        ]);

        return PlayCard::class;
    }

    function zombie(int $playerNo)
    {
        $ids = $this->game->cardManager->getPlayerHand($playerNo)->pluck('id')->values();
        shuffle($ids);
        $this->actGiveCards(array_slice($ids, 0, 3), $playerNo);
    }
}
