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
     * State args are broadcast to every player AND spectator. The playable cards are (part of) the
     * active player's hand, so they go under `_private`, keyed by player number (notify->setUseNo(true)).
     * With notify->alwaysMergePrivate() the active player's client simply reads `args.playableCards`;
     * everyone else gets no such key.
     *
     * (The official tutorial returns them publicly, which leaks the hand to anyone reading the traffic.)
     */
    public function getArgs(int $activePlayerNo): array
    {
        return [
            '_private' => [
                $activePlayerNo => [
                    'playableCards' => $this->game->cardManager->getPlayableCards($activePlayerNo)->values(),
                ],
            ],
        ];
    }

    /**
     * @throws UserException
     */
    #[PossibleAction]
    public function actPlayCard(int $id, int $activePlayerNo)
    {
        // Never trust the client: recompute what is playable.
        $card = $this->game->cardManager->getPlayableCards($activePlayerNo)->find(fn ($possibleCard) => $possibleCard->id === $id);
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

    function zombie(int $playerNo)
    {
        $zombieChoice = $this->getRandomZombieChoice($this->game->cardManager->getPlayableCards($playerNo)->values());
        return $this->actPlayCard($zombieChoice->id, $playerNo);
    }
}
