<?php
declare(strict_types=1);

namespace Bga\Games\HeartsJeffMlakar\States;

use Bga\GameFramework\StateType;
use Bga\Games\HeartsJeffMlakar\Game;

class EndTrick extends \Bga\GameFramework\States\GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 20,
            type: StateType::GAME,
            updateGameProgression: true, // progression = highest score, which only changes here
        );
    }

    public function onEnteringState()
    {
        [$playerNo, $points] = $this->game->cardManager->endTrick();

        $this->bga->notify->all("endTrick", clienttranslate('${player_name} captures the trick (${points} in the trick)'), [
            'playerNo' => $playerNo,
            'points' => $points,
        ]);

        if ($points !== 0) {
            $this->bga->playerScore->inc($playerNo, $points); // also updates the client's score counter
        }

        if ($this->game->cardManager->getPlayerHand($playerNo)->isEmpty()) {
            return EndRound::class;
        }

        return PlayCard::class;
    }
}
