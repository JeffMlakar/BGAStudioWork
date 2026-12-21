<?php
declare(strict_types=1);

namespace Bga\Games\HeartsJeffMlakar\States;

use Bga\GameFramework\StateType;
use Bga\Games\HeartsJeffMlakar\Game;

class EndRound extends \Bga\GameFramework\States\GameState
{

    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 30,
            type: StateType::GAME,
        );
    }

    public function onEnteringState()
    {
        if ($this->bga->playerScore->getMax() >= Game::END_SCORE) {
            return EndScore::class;
        }

        $this->game->cardManager->resetDeck();
        $dealtCards = $this->game->cardManager->dealCards();

        // One public notification; each player additionally receives their own hand through `_private`
        // (keyed by player number because of notify->setUseNo(true)). Spectators get no private part.
        $private = [];
        foreach ($dealtCards as $playerNo => $newHand) {
            $private[$playerNo] = [
                'hand' => $newHand->values(),
            ];
        }
        $this->bga->notify->all("dealtCards", clienttranslate('A new round starts'), [
            '_private' => $private,
        ]);

        return $this->game->redirectToNewRound();
    }
}
