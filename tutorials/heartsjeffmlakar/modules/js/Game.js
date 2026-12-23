/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * HeartsJeffMlakar implementation : © Jeff Mlakar
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * User interface logic (BGA Hearts tutorial, JavaScript track).
 */

// BGA client libraries, loaded before the game starts. bga-cards requires bga-animations.
/** @type {typeof globalThis.BgaAnimations} */
const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
/** @type {typeof globalThis.BgaCards} */
const BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');

/**
 * @typedef {Object} Card
 * @property {number} id
 * @property {number} locationArg player number owning the pile the card is in
 * @property {number} suit 1 spade, 2 heart, 3 club, 4 diamond
 * @property {number} value 2..14
 */
/**
 * @typedef {Player & { id: number, no: number }} HeartsPlayer
 */
/**
 * @typedef {Gamedatas<HeartsPlayer> & {
 *     hand?: Card[],
 *     playedCards: Card[]
 * }} HeartsGamedatas
 */
/**
 * @typedef {Object} PlayCardArgs
 * @property {Card[]} [playableCards] private arg: only present for the active player
 */

/**
 * Tells bga-cards how to draw a card. All stocks (hand, table, void) share this manager, which
 * guarantees a card exists only once in the DOM: adding it to a stock moves it from its previous one.
 */
class CardManager extends BgaCards.Manager {
    /**
     * @param {Game} game
     */
    constructor(game) {
        super({
            animationManager: game.animationManager,
            type: 'hearts-card', // CSS class of every card
            /**
             * @param {Card} card
             * @param {HTMLDivElement} div
             */
            setupFrontDiv: (card, div) => {
                // column / row of the card in the 13 x 4 sprite
                const nx = card.value - 2;
                const ny = card.suit - 1;
                div.style.backgroundPosition = `${nx * 100 / 12}% ${ny * 100 / 3}%`;
            },
            cardWidth: 84,
            cardHeight: 117,
            cardBorderRadius: '4px',
            isCardVisible: (card) => !!card.suit,
        });
    }
}

/** Passing variant: every player picks 3 cards at the same time (MULTIPLE_ACTIVE_PLAYER state). */
class GiveCards {
    /**
     * @param {Game} game
     * @param {Bga} bga
     */
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    /**
     * Players become active/inactive while the state stays the same, so the UI is driven from here
     * rather than from onEnteringState.
     *
     * @param {Object} args
     * @param {boolean} isCurrentPlayerActive
     */
    onPlayerActivationChange(args, isCurrentPlayerActive) {
        this.bga.statusBar.setTitle(isCurrentPlayerActive ?
            _('${you} must choose 3 cards to give to the player on your left') :
            _('All players must choose 3 cards to give to the player on their left')
        );

        this.button = null;
        if (!this.game.playerHand) {
            return; // spectator
        }

        this.game.playerHand.setSelectionMode(isCurrentPlayerActive ? 'multiple' : 'none');
        if (isCurrentPlayerActive) {
            this.button = this.bga.statusBar.addActionButton(
                _('Give the 3 selected cards'),
                () => this.bga.actions.performAction('actGiveCards', { ids: this.game.playerHand.getSelection().map(card => card.id) }),
                { disabled: this.game.playerHand.getSelection().length !== 3 }
            );
        }
    }

    onLeavingState() {
        this.button = null;
        this.game.playerHand?.setSelectionMode('none');
    }

    /**
     * @param {Card[]} selectedCards
     */
    onCardSelectionChange(selectedCards) {
        if (this.button) {
            this.button.disabled = selectedCards.length !== 3;
        }
    }
}

class PlayCard {
    /** @type {PlayCardArgs} */
    args;

    /**
     * @param {Game} game
     * @param {Bga} bga
     */
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    /**
     * @param {PlayCardArgs} args
     * @param {boolean} isCurrentPlayerActive
     */
    onEnteringState(args, isCurrentPlayerActive) {
        this.bga.statusBar.setTitle(isCurrentPlayerActive ?
            _('${you} must play a card') :
            _('${actplayer} must play a card')
        );

        if (isCurrentPlayerActive) {
            this.game.playerHand.setSelectionMode('single', args.playableCards);
        }
    }

    /**
     * @param {PlayCardArgs} args
     * @param {boolean} isCurrentPlayerActive
     */
    onLeavingState(args, isCurrentPlayerActive) {
        if (isCurrentPlayerActive) {
            this.game.playerHand.setSelectionMode('none');
        }
    }

    /**
     * @param {Card} card
     */
    onPlayCard(card) {
        if (!this.args.playableCards?.find(c => c.id === card.id)) {
            return;
        }
        this.bga.actions.performAction("actPlayCard", { id: card.id });
    }
}

export class Game {
    /** @type {BgaAnimations.Manager} */
    animationManager;
    /** @type {CardManager} */
    cardManager;
    /** @type {BgaCards.HandStock<Card>|undefined} only for players, not spectators */
    playerHand;
    /** @type {BgaCards.LineStock<Card>[]} the card each player has on the table, by player number */
    playedCards = [];
    /** @type {BgaCards.VoidStock<Card>[]} where captured tricks fly to and vanish, by player number */
    voids = [];

    /**
     * @param {Bga} bga
     */
    constructor(bga) {
        this.bga = bga;

        this.bga.states.register('GiveCards', new GiveCards(this, bga));
        this.bga.states.register('PlayCard', new PlayCard(this, bga));

        // this.bga.states.logger = console.log;
    }

    /**
     * @param {HeartsGamedatas} gamedatas
     */
    setup(gamedatas) {
        this.gamedatas = gamedatas;

        this.animationManager = new BgaAnimations.Manager({
            animationsActive: () => this.bga.gameui.bgaAnimationsActive(),
        });
        this.cardManager = new CardManager(this);

        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
            <div id="player-tables"></div>
        `);

        // One zone per player, holding the card they played in the current trick.
        Object.values(gamedatas.players).forEach(player => {
            const playerNo = this.bga.players.getPlayerNoById(Number(player.id));
            document.getElementById('player-tables').insertAdjacentHTML('beforeend', `
                <div id="player-${playerNo}-zone" class="player-table whiteblock">
                    <strong>${this.bga.players.getFormattedPlayerName(Number(player.id))}</strong>
                    <div id="player-${playerNo}-played-card" class="played-card"></div>
                </div>
            `);
            this.voids[playerNo] = new BgaCards.VoidStock(this.cardManager, document.querySelector(`#player-${playerNo}-zone strong`));
            this.playedCards[playerNo] = new BgaCards.LineStock(this.cardManager, document.getElementById(`player-${playerNo}-played-card`));
            this.playedCards[playerNo].addCards(gamedatas.playedCards.filter(card => card.locationArg === playerNo));
        });

        // The viewer's own hand. Spectators have none (and are never sent one).
        if (!this.bga.players.isCurrentPlayerSpectator()) {
            document.getElementById('player-tables').insertAdjacentHTML('afterend', `
                <div class="player-hand whiteblock">
                    <strong>${_('Your hand')}</strong>
                    <div id="myhand"></div>
                </div>
            `);
            this.playerHand = new BgaCards.HandStock(this.cardManager, document.getElementById('myhand'), {
                sort: BgaCards.sort('suit', 'value'),
            });
            this.playerHand.addCards(gamedatas.hand);

            // Route clicks to whichever state is current; states that do not care simply lack the method.
            this.playerHand.onCardClick = card => this.bga.states.getCurrentMainStateClass().onPlayCard?.(card);
            this.playerHand.onSelectionChange = selectedCards => this.bga.states.getCurrentMainStateClass().onCardSelectionChange?.(selectedCards);
        }

        this.setupNotifications();
    }

    ///////////////////////////////////////////////////
    //// Notifications

    setupNotifications() {
        this.bga.notifications.setupPromiseNotifications({
            // logger: console.log
        });
    }

    /**
     * @param {Object} args
     * @param {number} args.playerNo
     * @param {Card} args.card
     */
    async notif_playedCard(args) {
        // Moves the card out of our hand if it was there; creates it otherwise.
        await this.playedCards[args.playerNo].addCard(args.card);
    }

    /**
     * @param {Object} args
     * @param {number} args.playerNo the trick winner
     */
    async notif_endTrick(args) {
        const winnerZone = document.getElementById(`player-${args.playerNo}-zone`);

        winnerZone.classList.add('trick-winner');
        await this.bga.gameui.wait(1000);

        const trickCards = [];
        this.playedCards.forEach(playedCardStock => trickCards.push(...playedCardStock.getCards()));
        await this.voids[args.playerNo].addCards(trickCards, { fromPlaceholder: 'off', toPlaceholder: 'off' });

        winnerZone.classList.remove('trick-winner');
    }

    /**
     * New round, or passed cards arriving. `hand` is a private arg: absent for spectators.
     *
     * @param {Object} args
     * @param {Card[]} [args.hand]
     */
    async notif_dealtCards(args) {
        if (args.hand) {
            await this.playerHand.addCards(args.hand);
        }
    }

    /**
     * Private notification to the player who passed cards.
     *
     * @param {Object} args
     * @param {Card[]} args.cards
     */
    async notif_giveCards(args) {
        await this.playerHand.removeCards(args.cards);
    }
}

// Exported for unit tests only (src/tests); BGA only uses `Game`.
export { PlayCard, GiveCards };
