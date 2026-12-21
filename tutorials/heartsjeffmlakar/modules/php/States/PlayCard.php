<?php

declare(strict_types=1);

namespace Bga\Games\HeartsJeffMlakar\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\HeartsJeffMlakar\Game;

class PlayCard extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 10,
            type: StateType::ACTIVE_PLAYER,
        );
    }

    /**
     * NB: these args are public (sent to every client). The playable cards reveal part of the active
     * player's hand to anyone reading the network traffic; a production game would send them under
     * the `_private` key instead. Kept as in the official tutorial.
     */
    public function getArgs(int $activePlayerNo): array
    {
        return [
            "playableCards" => $this->game->cardManager->getPlayableCards($activePlayerNo)->values(),
        ];
    }

    /**
     * @throws UserException
     */
    #[PossibleAction]
    public function actPlayCard(int $id, int $activePlayerNo, array $args)
    {
        $card = array_find($args['playableCards'], fn ($possibleCard) => $possibleCard->id === $id);
        if (!$card) {
            throw new UserException(clienttranslate("Impossible move"));
        }

        $this->game->cardManager->playCard($activePlayerNo, $card);

        // player_name and card_name are filled in by the decorator in Game::__construct.
        $this->bga->notify->all("playedCard", clienttranslate('${player_name} plays a ${card_name}'), [
            'playerNo' => $activePlayerNo,
            'card' => $card,
        ]);

        return NextPlayer::class;
    }

    function zombie(int $playerNo, array $args)
    {
        $zombieChoice = $this->getRandomZombieChoice($args['playableCards']);
        return $this->actPlayCard($zombieChoice->id, $playerNo, $args);
    }
}
