import { afterEach, vi } from 'vitest';

// Game.js loads BGA libraries at import time and declares `class CardManager extends
// BgaCards.Manager`, so bga-cards needs at least an empty Manager class to extend.
vi.stubGlobal('importEsmLib', async (name) => {
    if (name === 'bga-animations') {
        return {};
    }
    if (name === 'bga-cards') {
        return { Manager: class {} };
    }

    throw new Error(`Unexpected BGA library import: ${name}`);
});

afterEach(() => {
    document.body.replaceChildren();
    vi.useRealTimers();
});
