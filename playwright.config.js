// Playwright runs the block's browser tests (tests/Browser/*.spec.js) in Chromium. Each test serves
// the page `tests/Integration/CardsStyleTest.php` renders into tests/Fixtures/a11y/, and the built
// script from resources/dist/frontend/, through request routing, so no server is started. Run
// `npm run build` first after a change to the script. In CI the shared chain's browser-tests job
// installs Chromium and runs `npm run test:browser`.
import { defineConfig, devices } from '@playwright/test'

export default defineConfig({
    testDir: 'tests/Browser',
    testMatch: '*.spec.js',
    forbidOnly: !!process.env.CI,
    retries: 0,
    reporter: process.env.CI ? [['list'], ['github']] : 'list',
    use: {
        trace: 'retain-on-failure',
    },
    projects: [
        {
            name: 'chromium',
            use: {
                ...devices['Desktop Chrome'],
                // PLAYWRIGHT_CHANNEL=chrome runs an installed Chrome instead of Playwright's Chromium
                channel: process.env.PLAYWRIGHT_CHANNEL || undefined,
            },
        },
    ],
})
