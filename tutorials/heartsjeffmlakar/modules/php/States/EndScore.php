<?php

declare(strict_types=1);

namespace Bga\Games\HeartsJeffMlakar\States;

use Bga\GameFramework\GameResult\GameResult;
use Bga\GameFramework\StateType;
use Bga\Games\HeartsJeffMlakar\Game;

class EndScore extends \Bga\GameFramework\States\GameState
{

    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 98,
            type: StateType::GAME,
        );
    }

    /**
     * Last state before the framework's game end. Returning a GameResult ends the game.
     * In Hearts the LOWEST score wins, hence reverseScore.
     */
    public function onEnteringState()
    {
        return GameResult::individualRanking(reverseScore: true);
    }
}
