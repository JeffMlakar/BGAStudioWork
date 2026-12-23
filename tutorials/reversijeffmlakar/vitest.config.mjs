import { defineConfig } from 'vitest/config';

export default defineConfig({
    test: {
        environment: 'jsdom',
        include: ['src/tests/**/*.test.{js,ts}'],
        setupFiles: ['./src/tests/setup.js'],
        restoreMocks: true,
        unstubGlobals: true,
    },
});
