<?php

declare(strict_types=1);

namespace Bga\Games\HeartsJeffMlakar\States;

use Bga\GameFramework\StateType;
use Bga\Games\HeartsJeffMlakar\Game;

class NextPlayer extends \Bga\GameFramework\States\GameState
{

    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 90,
            type: StateType::GAME,
        );
    }

    function onEnteringState(int $activePlayerId)
    {
        $this->game->giveExtraTime($activePlayerId);

        // Everyone has played: resolve the trick (EndTrick picks the next active player itself).
        if ($this->game->cardManager->getPlayedCards()->count() === $this->game->getPlayerCount()) {
            return EndTrick::class;
        }

        $this->game->activeNextPlayer();

        return PlayCard::class;
    }
}
