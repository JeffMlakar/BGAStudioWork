<?php

declare(strict_types=1);

namespace Bga\Games\ReversiJeffMlakar\States;

use Bga\GameFramework\StateType;
use Bga\Games\ReversiJeffMlakar\Game;

class NextPlayer extends \Bga\GameFramework\States\GameState
{

    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 90,
            type: StateType::GAME,
            updateGameProgression: true,
        );
    }

    /**
     * Activate the next player, then decide: play, pass (re-enter this state) or end the game.
     */
    function onEnteringState()
    {
        $activePlayerId = (int)$this->game->activeNextPlayer();
        $this->game->giveExtraTime($activePlayerId);

        $activePlayerNo = (int)$this->game->getPlayerNoById($activePlayerId);
        $side = $this->game->getPlayerDiscSide($activePlayerNo);
        $board = $this->game->boardManager->getBoardDiscs();

        // A full board, or a player with no disc left, ends the game immediately.
        $gameEnd = $board->count() === 64 || $board->find(fn ($disc) => $disc->side === $side) === null;
        if (!$gameEnd && empty($this->game->boardManager->getPossibleMoves($side))) {
            $gameEnd = empty($this->game->boardManager->getPossibleMoves(3 - $side));
            if (!$gameEnd) {
                // Only the opponent can play: skip this player's turn.
                return NextPlayer::class;
            }
        }

        return $gameEnd ? EndScore::class : PlayDisc::class;
    }
}
