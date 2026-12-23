import { beforeEach, describe, expect, it, vi } from 'vitest';
import { GiveCards, PlayCard } from '../../modules/js/Game.js';

/** A stand-in for the bga-cards HandStock: only what the state classes call. */
function fakeHand(selection = []) {
    return {
        selection,
        setSelectionMode: vi.fn(),
        getSelection() { return this.selection; },
    };
}

/** A stand-in for the framework's `bga` object. */
function fakeBga() {
    return {
        statusBar: {
            setTitle: vi.fn(),
            // The real method returns the button element.
            addActionButton: vi.fn((label, callback, options = {}) => {
                const button = document.createElement('button');
                button.disabled = !!options.disabled;
                button.addEventListener('click', callback);
                document.body.append(button);
                return button;
            }),
        },
        actions: { performAction: vi.fn().mockResolvedValue({}) },
    };
}

beforeEach(() => {
    vi.stubGlobal('_', text => text);
});

describe('PlayCard', () => {
    let bga, game, state;

    beforeEach(() => {
        bga = fakeBga();
        game = { playerHand: fakeHand() };
        state = new PlayCard(game, bga);
    });

    /** Clicking a playable card sends exactly that card's id to the server. */
    it('sends actPlayCard for a playable card', () => {
        state.args = { playableCards: [{ id: 7 }, { id: 12 }] };

        state.onPlayCard({ id: 12 });

        expect(bga.actions.performAction).toHaveBeenCalledExactlyOnceWith('actPlayCard', { id: 12 });
    });

    /** A card outside the playable list is ignored on the client (the server would refuse it too). */
    it('ignores a card that is not playable', () => {
        state.args = { playableCards: [{ id: 7 }] };

        state.onPlayCard({ id: 12 });

        expect(bga.actions.performAction).not.toHaveBeenCalled();
    });

    /** playableCards is a private arg: other players and spectators do not receive it. */
    it('ignores clicks when the private playableCards arg is absent', () => {
        state.args = {};

        state.onPlayCard({ id: 12 });

        expect(bga.actions.performAction).not.toHaveBeenCalled();
    });

    /** Only the active player's hand becomes selectable, restricted to the playable cards. */
    it('enables selection only for the active player', () => {
        const playableCards = [{ id: 7 }];

        state.onEnteringState({ playableCards }, true);
        expect(game.playerHand.setSelectionMode).toHaveBeenCalledWith('single', playableCards);

        game.playerHand.setSelectionMode.mockClear();
        state.onEnteringState({}, false);
        expect(game.playerHand.setSelectionMode).not.toHaveBeenCalled();
    });
});

describe('GiveCards', () => {
    let bga, game, state;

    beforeEach(() => {
        bga = fakeBga();
        game = { playerHand: fakeHand() };
        state = new GiveCards(game, bga);
    });

    /** The confirm button exists for an active player but stays disabled until 3 cards are chosen. */
    it('enables the button only with exactly 3 selected cards', () => {
        state.onPlayerActivationChange({}, true);
        const button = document.querySelector('button');
        expect(button.disabled).toBe(true);

        state.onCardSelectionChange([{ id: 1 }, { id: 2 }, { id: 3 }]);
        expect(button.disabled).toBe(false);

        state.onCardSelectionChange([{ id: 1 }, { id: 2 }, { id: 3 }, { id: 4 }]);
        expect(button.disabled).toBe(true);
    });

    /** Clicking the button sends the ids of the selected cards. */
    it('sends the selected card ids', () => {
        game.playerHand.selection = [{ id: 4 }, { id: 9 }, { id: 21 }];
        state.onPlayerActivationChange({}, true);

        document.querySelector('button').click();

        expect(bga.actions.performAction).toHaveBeenCalledExactlyOnceWith('actGiveCards', { ids: [4, 9, 21] });
    });

    /** A player who has already passed their cards loses the button and the selection mode. */
    it('removes controls once the player is no longer active', () => {
        state.onPlayerActivationChange({}, false);

        expect(bga.statusBar.addActionButton).not.toHaveBeenCalled();
        expect(game.playerHand.setSelectionMode).toHaveBeenCalledWith('none');
    });

    /** Spectators have no hand; the state must not crash for them. */
    it('does nothing interactive for a spectator', () => {
        game.playerHand = undefined;

        expect(() => state.onPlayerActivationChange({}, false)).not.toThrow();
        expect(bga.statusBar.addActionButton).not.toHaveBeenCalled();
    });
});
