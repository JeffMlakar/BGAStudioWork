import { beforeEach, describe, expect, it, vi } from 'vitest';
import { PlayDisc } from '../../modules/js/Game.js';

describe('PlayDisc.updatePossibleMoves', () => {
    let state;

    beforeEach(() => {
        document.body.innerHTML = '<div id="board"></div>';
        const board = document.getElementById('board');
        for (let y = 1; y <= 8; y++) {
            for (let x = 1; x <= 8; x++) {
                board.insertAdjacentHTML('beforeend',
                    `<div id="square_${x}_${y}" class="square"></div>`);
            }
        }

        // This method only uses the DOM, so skip the game and BGA constructor dependencies.
        state = Object.create(PlayDisc.prototype);
    });

    /** Checks that exactly the supplied squares become selectable. */
    it('highlights the supplied possible moves', () => {
        state.updatePossibleMoves([{ x: 3, y: 5 }, { x: 4, y: 6 }]);

        expect(selectableIds()).toEqual(['square_3_5', 'square_4_6']);
    });

    /** Checks that a new list removes old highlights before adding new ones. */
    it('replaces the previous possible moves', () => {
        state.updatePossibleMoves([{ x: 3, y: 5 }]);

        state.updatePossibleMoves([{ x: 6, y: 4 }]);

        expect(selectableIds()).toEqual(['square_6_4']);
    });

    /** Checks that an empty list clears all highlights, as when leaving the state. */
    it('clears the highlights when there are no possible moves', () => {
        state.updatePossibleMoves([{ x: 3, y: 5 }, { x: 4, y: 6 }]);

        state.updatePossibleMoves([]);

        expect(selectableIds()).toEqual([]);
    });
});

/** Returns the highlighted square IDs in a stable order for assertions. */
function selectableIds() {
    return Array.from(document.querySelectorAll('.square.selectable'),
        square => square.id).sort();
}

describe('PlayDisc.onEnteringState', () => {
    let state;
    let setTitle;

    beforeEach(() => {
        vi.stubGlobal('_', text => text);
        document.body.innerHTML = '<div id="square_3_5" class="square"></div>';
        setTitle = vi.fn();
        state = new PlayDisc({}, { statusBar: { setTitle } });
    });

    /** The active player sees their legal squares and a "you" prompt. */
    it('highlights moves for the active player', () => {
        state.onEnteringState({ possibleMoves: [{ x: 3, y: 5 }] }, true);

        expect(selectableIds()).toEqual(['square_3_5']);
        expect(setTitle).toHaveBeenCalledWith('${you} must play a disc');
    });

    /** Other players must not see the active player's choices highlighted. */
    it('highlights nothing for an inactive player', () => {
        state.onEnteringState({ possibleMoves: [{ x: 3, y: 5 }] }, false);

        expect(selectableIds()).toEqual([]);
        expect(setTitle).toHaveBeenCalledWith('${actplayer} must play a disc');
    });
});
