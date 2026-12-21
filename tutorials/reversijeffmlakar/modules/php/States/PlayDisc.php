<?php

declare(strict_types=1);

namespace Bga\Games\ReversiJeffMlakar\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\ReversiJeffMlakar\Game;

class PlayDisc extends GameState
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
     * Data sent to the client with this state. `$activePlayerNo` is injected by name.
     */
    public function getArgs(int $activePlayerNo): array
    {
        return [
            "possibleMoves" => $this->game->boardManager->getPossibleMoves($this->game->getPlayerDiscSide($activePlayerNo)),
        ];
    }

    /**
     * Player action. x/y come from the client's performAction("actPlayDisc", {x, y}); the parameter
     * names must match. `$activePlayerNo` and `$args` (= getArgs()) are injected by name.
     *
     * @throws UserException
     */
    #[PossibleAction]
    public function actPlayDisc(int $x, int $y, int $activePlayerNo, array $args)
    {
        // Never trust the client: re-check the move server side.
        if (!array_any($args['possibleMoves'], fn ($move) => $move['x'] === $x && $move['y'] === $y)) {
            throw new UserException(clienttranslate("Impossible move"));
        }

        $discSide = $this->game->getPlayerDiscSide($activePlayerNo);
        [$newDisc, $flippedDiscs] = $this->game->boardManager->playDisc($x, $y, $discSide);

        // Statistics
        $this->bga->playerStats->inc('flippedDiscs', $flippedDiscs->count(), $activePlayerNo);
        $updatedStat = 'discPlayedOnCenter';
        $onXEdge = $x === 1 || $x === 8;
        $onYEdge = $y === 1 || $y === 8;
        if ($onXEdge && $onYEdge) {
            $updatedStat = 'discPlayedOnCorner';
        } else if ($onXEdge || $onYEdge) {
            $updatedStat = 'discPlayedOnBorder';
        }
        $this->bga->playerStats->inc($updatedStat, 1, $activePlayerNo);

        // Tell every client what happened. player_name is added by the decorator in Game::__construct.
        $this->bga->notify->all("playedDisc", clienttranslate('${player_name} plays a disc and flips ${flipped_count} disc(s)'), [
            'playerNo' => $activePlayerNo,
            'discSide' => $discSide,
            'x' => $x,
            'y' => $y,
            'flippedDiscs' => $flippedDiscs->map(fn ($disc) => ['x' => $disc->x, 'y' => $disc->y])->values(),
            'flipped_count' => $flippedDiscs->count(), // only for the log
        ]);

        // Score = number of discs on the board. Setting the counter also updates the client's panel.
        $board = $this->game->boardManager->getBoardDiscs();
        foreach ($this->game->loadPlayersBasicInfos() as $player) {
            $playerNo = (int)$player['player_no'];
            $playerDiscSide = $this->game->getPlayerDiscSide($playerNo);
            $this->bga->playerScore->set($playerNo, $board->count(fn ($disc) => $disc->side === $playerDiscSide));
        }

        return NextPlayer::class;
    }

    /**
     * Called when the active player has left the game: play a random legal move.
     * Never use getCurrentPlayerId() here; there is no current player.
     */
    function zombie(int $playerNo, array $args)
    {
        $zombieChoice = $this->getRandomZombieChoice($args['possibleMoves']);
        return $this->actPlayDisc($zombieChoice['x'], $zombieChoice['y'], $playerNo, $args);
    }
}
