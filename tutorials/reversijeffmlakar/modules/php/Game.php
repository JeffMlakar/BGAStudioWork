<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * ReversiJeffMlakar implementation : © Jeff Mlakar
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * Game.php
 *
 * Main entry point of the game logic (BGA Reversi tutorial).
 */
declare(strict_types=1);

namespace Bga\Games\ReversiJeffMlakar;

use Bga\Games\ReversiJeffMlakar\Board\BoardManager;
use Bga\Games\ReversiJeffMlakar\States\PlayDisc;

class Game extends \Bga\GameFramework\Table
{
    public BoardManager $boardManager;

    public function __construct()
    {
        parent::__construct();

        // Address players by their table position (1, 2) instead of their id in scores and stats.
        $this->bga->playerScore->setUseNo(true);
        $this->bga->playerStats->setUseNo(true);

        $this->boardManager = new BoardManager($this);

        // Complete notification args automatically: any message using ${player_name} with a playerNo arg.
        $this->bga->notify->addDecorator(function (string $message, array $args) {
            if (isset($args['playerNo']) && !isset($args['player_name']) && str_contains($message, '${player_name}')) {
                $args['player_name'] = $this->getPlayerNameByNo($args['playerNo']);
            }

            return $args;
        });
    }

    /** Disc side (1 = white, 2 = black) of the player sitting at position $playerNo. */
    public function getPlayerDiscSide(int $playerNo): int
    {
        return $this->getPlayerColorByNo($playerNo) === '000000' ? 2 : 1;
    }

    /**
     * Game progression, integer 0..100. Called in states flagged updateGameProgression.
     */
    public function getGameProgression()
    {
        return (int)round($this->boardManager->getBoardDiscs()->count() / 64 * 100);
    }

    /**
     * DB migration hook, only relevant once the game is published and its schema changes.
     *
     * @param int $from_version
     * @return void
     */
    public function upgradeTableDb($from_version)
    {
    }

    /**
     * Everything the client needs to draw the current situation, as seen by $currentPlayerId.
     * Called at game start and on every page refresh. Must never leak hidden information.
     */
    protected function getAllDatas(int $currentPlayerId): array
    {
        $result = [];

        $result["players"] = array_map(
            static fn (array $player): array => [
                "id" => (int)$player["player_id"],
                "no" => (int)$player["player_no"],
            ],
            $this->loadPlayersBasicInfos(),
        );

        // Collections are keyed by item id: ->values() gives the client a plain array.
        $result['board'] = $this->boardManager->getBoardDiscs()->values();

        return $result;
    }

    /**
     * Called once when the table starts. Returns the first state.
     */
    protected function setupNewGame($players, $options = [])
    {
        $this->boardManager->initDb();

        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos['player_colors'];

        $query_values = [];
        foreach ($players as $player_id => $player) {
            $query_values[] = vsprintf("(%s, '%s', '%s')", [
                $player_id,
                array_shift($default_colors),
                addslashes($player["player_name"]),
            ]);
        }

        static::DbQuery(
            sprintf(
                "INSERT INTO `player` (`player_id`, `player_color`, `player_name`) VALUES %s",
                implode(",", $query_values)
            )
        );

        $this->reattributeColorsBasedOnPreferences($players, $gameinfos["player_colors"]);
        $this->reloadPlayersBasicInfos();

        // Both players start with 2 discs on the board.
        $this->bga->playerScore->setAll(2, null);

        // Statistics must be initialised or they show "-" in the results.
        $this->bga->playerStats->init(['discPlayedOnCorner', 'discPlayedOnBorder', 'discPlayedOnCenter', 'flippedDiscs'], 0);

        $this->boardManager->setup();

        // Activate the first player once everything is ready.
        $this->activeNextPlayer();

        return PlayDisc::class;
    }
}
