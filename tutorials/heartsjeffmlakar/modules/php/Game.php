<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * HeartsJeffMlakar implementation : © Jeff Mlakar
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * Game.php
 *
 * Main entry point of the game logic (BGA Hearts tutorial).
 */
declare(strict_types=1);

namespace Bga\Games\HeartsJeffMlakar;

use Bga\GameFramework\Actions\Debug;
use Bga\Games\HeartsJeffMlakar\Cards\CardLocation;
use Bga\Games\HeartsJeffMlakar\Cards\CardManager;
use Bga\Games\HeartsJeffMlakar\States\GiveCards;
use Bga\Games\HeartsJeffMlakar\States\PlayCard;

const SUITS = [
    1 => '♠',
    2 => '♥',
    3 => '♣',
    4 => '♦',
];

const VALUES = [
    2 => '2',
    3 => '3',
    4 => '4',
    5 => '5',
    6 => '6',
    7 => '7',
    8 => '8',
    9 => '9',
    10 => '10',
    11 => 'J',
    12 => 'Q',
    13 => 'K',
    14 => 'A',
];

class Game extends \Bga\GameFramework\Table
{
    /** The game ends at the end of a round once a player has this many points. */
    public const END_SCORE = 100;

    /** Id of the "Passing cards variant" table option in gameoptions.jsonc. */
    public const OPTION_PASSING_CARDS = 101;

    public CardManager $cardManager;

    public function __construct()
    {
        parent::__construct();

        // Work with player numbers (table positions 1..n) rather than player ids everywhere.
        $this->bga->playerScore->setUseNo(true);
        $this->bga->playerStats->setUseNo(true);
        $this->bga->notify->setUseNo(true);
        // Private args are merged into the client's `args` instead of sitting under `args._private`.
        $this->bga->notify->alwaysMergePrivate();

        $this->cardManager = new CardManager($this);

        $this->bga->notify->addDecorator(function (string $message, array $args) {
            if (isset($args['playerNo']) && !isset($args['player_name']) && str_contains($message, '${player_name}')) {
                $args['player_name'] = $this->getPlayerNameByNo($args['playerNo']);
            }

            if (isset($args['card']) && !isset($args['card_name']) && str_contains($message, '${card_name}')) {
                $args['card_name'] = SUITS[$args['card']->suit] . VALUES[$args['card']->value];
            }

            return $args;
        });
    }

    public function isPassingCardsVariantActivated(): bool
    {
        return boolval($this->bga->tableOptions->get(self::OPTION_PASSING_CARDS));
    }

    /** First state of a round, depending on the table option. */
    public function redirectToNewRound()
    {
        return $this->isPassingCardsVariantActivated() ? GiveCards::class : PlayCard::class;
    }

    /**
     * Game progression, integer 0..100: how close the worst player is to the end score.
     */
    public function getGameProgression()
    {
        return (int)min(100, round($this->bga->playerScore->getMax() * 100 / self::END_SCORE));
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
     * Everything the client needs to draw the current situation.
     * `$currentPlayerNo` is injected by name: the viewer's player number, or null for a spectator.
     * Only return what that viewer is allowed to see.
     */
    protected function getAllDatas(?int $currentPlayerNo): array
    {
        $result = [];

        $result["players"] = array_map(
            static fn (array $player): array => [
                "id" => (int)$player["player_id"],
                "no" => (int)$player["player_no"],
            ],
            $this->loadPlayersBasicInfos(),
        );

        // Private: only the viewer's own hand.
        if ($currentPlayerNo !== null) {
            $result['hand'] = $this->cardManager->getPlayerHand($currentPlayerNo)->values();
        }

        // Public: cards on the table.
        $result['playedCards'] = $this->cardManager->getPlayedCards()->values();

        return $result;
    }

    /**
     * Called once when the table starts. Returns the first state.
     */
    protected function setupNewGame($players, $options = [])
    {
        $this->cardManager->initDb();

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

        $this->bga->tableStats->init(['rounds'], 0);
        $this->bga->playerStats->init(['getQueenOfSpades', 'getHeart', 'getNoPoints'], 0);

        $this->cardManager->setup();
        // Also activates the holder of the 2 of clubs, so no activeNextPlayer() here.
        $this->cardManager->dealCards();

        return $this->redirectToNewRound();
    }

    /**
     * Debug functions: every public `debug_*` method shows up in the Studio debug toolbar (bug icon).
     * `reload: true` refreshes the page afterwards. They are never callable in production.
     */
    #[Debug(reload: true)]
    public function debug_almostEmptyHand()
    {
        foreach ($this->loadPlayersBasicInfos() as $player) {
            $hand = $this->cardManager->getPlayerHand((int)$player['player_no']);
            $this->cardManager->items->moveItems($hand->slice(1), CardLocation::DECK);
        }
    }

    /** Give a player a score, e.g. to test the end of the game at 100. */
    #[Debug(reload: true)]
    public function debug_setScore(int $playerNo, int $score)
    {
        $this->bga->playerScore->set($playerNo, $score);
    }
}
