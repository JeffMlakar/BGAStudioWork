import { afterEach, vi } from 'vitest';

// Game.js loads BGA libraries at import time. Provide empty substitutes so the module can be
// imported without contacting BGA; anything unexpected fails loudly.
vi.stubGlobal('importEsmLib', async (name) => {
    if (name === 'bga-animations') {
        return {};
    }

    throw new Error(`Unexpected BGA library import: ${name}`);
});

afterEach(() => {
    document.body.replaceChildren();
    vi.useRealTimers();
});
