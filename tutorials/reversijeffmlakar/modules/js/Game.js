/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * ReversiJeffMlakar implementation : © Jeff Mlakar
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * User interface logic (BGA Reversi tutorial, JavaScript track).
 */

// BGA client libraries are loaded on demand. The game waits for this before starting.
/** @type {typeof globalThis.BgaAnimations} */
const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');

/**
 * @typedef {Player & { id: number, no: number }} ReversiPlayer
 */
/**
 * @typedef {Object} BoardPosition
 * @property {number} x
 * @property {number} y
 */
/**
 * @typedef {BoardPosition & { side: number }} Disc
 */
/**
 * @typedef {Gamedatas<ReversiPlayer> & { board: Disc[] }} ReversiGamedatas
 */
/**
 * @typedef {Object} PlayDiscArgs
 * @property {BoardPosition[]} possibleMoves
 */

const BOARD_SIZE = 8;

/**
 * One client class per PHP state class that needs UI. The framework calls onEnteringState /
 * onLeavingState / onPlayerActivationChange by name; the state's args are also in this.args.
 */
class PlayDisc {
    /** @type {PlayDiscArgs} */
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
     * @param {PlayDiscArgs} args
     * @param {boolean} isCurrentPlayerActive
     */
    onEnteringState(args, isCurrentPlayerActive) {
        this.bga.statusBar.setTitle(isCurrentPlayerActive ?
            _('${you} must play a disc') :
            _('${actplayer} must play a disc')
        );

        if (isCurrentPlayerActive) {
            this.updatePossibleMoves(args.possibleMoves);
        }
    }

    onLeavingState() {
        this.updatePossibleMoves([]);
    }

    /**
     * @param {BoardPosition[]} possibleMoves
     */
    updatePossibleMoves(possibleMoves) {
        document.querySelectorAll('.selectable').forEach(div => div.classList.remove('selectable'));

        possibleMoves.forEach(move =>
            document.getElementById(`square_${move.x}_${move.y}`).classList.add('selectable')
        );
    }

    /**
     * Square click, routed here by Game only while this state is the current one.
     *
     * @param {number} x
     * @param {number} y
     */
    onPlayDisc(x, y) {
        // The server re-checks; this only avoids pointless requests.
        if (!this.args.possibleMoves.find(move => move.x === x && move.y === y)) {
            return;
        }
        this.bga.actions.performAction("actPlayDisc", { x, y });
    }
}

export class Game {
    /** @type {BgaAnimations.Manager} */
    animationManager;

    /**
     * @param {Bga} bga
     */
    constructor(bga) {
        this.bga = bga;

        // Register the state classes under the PHP state class name.
        this.playDisc = new PlayDisc(this, bga);
        this.bga.states.register('PlayDisc', this.playDisc);

        // Uncomment to trace state changes in the console while developing.
        // this.bga.states.logger = console.log;
    }

    /**
     * Build the whole interface from the data returned by PHP getAllDatas().
     * Called at game start and on every refresh (F5).
     *
     * @param {ReversiGamedatas} gamedatas
     */
    setup(gamedatas) {
        this.gamedatas = gamedatas;

        this.animationManager = new BgaAnimations.Manager({
            animationsActive: () => this.bga.gameui.bgaAnimationsActive(),
        });

        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `<div id="board"></div>`);

        // Row by row, to match the CSS grid fill order.
        const board = document.getElementById('board');
        for (let y = 1; y <= BOARD_SIZE; y++) {
            for (let x = 1; x <= BOARD_SIZE; x++) {
                board.insertAdjacentHTML('beforeend', `<div id="square_${x}_${y}" data-x="${x}" data-y="${y}" class="square"></div>`);
                document.getElementById(`square_${x}_${y}`).addEventListener('click',
                    () => this.bga.states.getCurrentMainStateClass().onPlayDisc?.(x, y));
            }
        }

        gamedatas.board.forEach(disc => this.addDiscOnBoard(disc.x, disc.y, disc.side));

        this.setupNotifications();
    }

    ///////////////////////////////////////////////////
    //// Utility methods

    /**
     * @param {number} x
     * @param {number} y
     * @param {number} side 1 = white, 2 = black
     * @param {?HTMLElement} fromElement when given, the disc fades in from this element
     */
    async addDiscOnBoard(x, y, side, fromElement = undefined) {
        const discId = `disc_${x}_${y}`;

        document.getElementById(`square_${x}_${y}`).insertAdjacentHTML('beforeend', `
            <div class="disc" data-side="${side}" id="${discId}">
                <div class="disc-faces">
                    <div class="disc-face" data-side="1"></div>
                    <div class="disc-face" data-side="2"></div>
                </div>
            </div>
        `);

        if (fromElement) {
            await this.animationManager.fadeIn(document.getElementById(discId), fromElement);
        }
    }

    /**
     * Flips a disc with an animation.
     *
     * @param {BoardPosition} disc
     * @param {number} side
     */
    async animateFlippedDisc(disc, side) {
        const squareDiv = document.getElementById(`square_${disc.x}_${disc.y}`);
        const discDiv = document.getElementById(`disc_${disc.x}_${disc.y}`);

        squareDiv.classList.add('flip-animation');
        await this.bga.gameui.wait(500);

        discDiv.dataset.side = `${side}`;

        const parallelAnimations = [{
            keyframes: [ // flip
                { transform: `rotateY(180deg)` },
                { transform: `rotateY(0deg)` },
            ]
        }, {
            keyframes: [ // lift
                { transform: `translate(0, -12px) scale(1.2)`, offset: 0.5 },
            ]
        }];

        await this.animationManager.slideAndAttach(discDiv, squareDiv, { duration: 1000, parallelAnimations });

        squareDiv.classList.remove('flip-animation');
        await this.bga.gameui.wait(500);
    }

    ///////////////////////////////////////////////////
    //// Notifications

    setupNotifications() {
        // Wires every `notif_<name>` method of this class to the PHP notification `<name>`.
        // An async handler makes the framework wait for it before handling the next notification.
        this.bga.notifications.setupPromiseNotifications({
            // logger: console.log
        });
    }

    /**
     * @param {Object} args
     * @param {number} args.playerNo
     * @param {number} args.discSide
     * @param {number} args.x
     * @param {number} args.y
     * @param {BoardPosition[]} args.flippedDiscs
     * @returns {Promise<void>}
     */
    async notif_playedDisc(args) {
        await this.addDiscOnBoard(args.x, args.y, args.discSide, this.bga.playerPanels.getElementByNo(args.playerNo));

        await Promise.all(
            args.flippedDiscs.map(flippedDisc => this.animateFlippedDisc(flippedDisc, args.discSide))
        );
    }
}

// Exported for unit tests only (src/tests); BGA only uses `Game`.
export { PlayDisc };
