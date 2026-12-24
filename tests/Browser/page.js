// cspell:ignore networkidle
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'

/**
 * Serves a page `tests/Integration/CardsStyleTest.php` renders (two Filtered List blocks in one
 * display style, each in its page builder band) with the built script and stylesheet, by request routing, so no server is
 * started. Run `npm run build` first after a change to either.
 */
const root = resolve(import.meta.dirname, '../..')
const pages = Object.fromEntries(['cards', 'list', 'table'].map((style) => [style, readFileSync(resolve(root, `tests/Fixtures/a11y/${style}.html`), 'utf8')]))
const script = readFileSync(resolve(root, 'resources/dist/frontend/filtered-list.js'), 'utf8')
const stylesheet = readFileSync(resolve(root, 'resources/dist/frontend/filtered-list.css'), 'utf8')
const origin = 'http://localhost'

/**
 * The display styles, each with its own saved page.
 */
export const STYLES = Object.keys(pages)

/**
 * The two backgrounds a band can have, as the host theme draws them: `bg-auto` alternates between
 * these, so checking both covers it.
 */
export const BACKGROUNDS = { white: '#ffffff', gray: '#faf8f9' }

/**
 * Open the saved page.
 *
 * @param {import('@playwright/test').Page} page The page.
 * @param {{ blockScript?: boolean, blockStylesheet?: boolean, background?: keyof BACKGROUNDS, style?: string }} options
 *     Whether to refuse the script or the stylesheet, which background to paint the bands with
 *     (white, as the saved page's bands are, when not given), and which style's page to open
 *     (cards when not given).
 */
export async function open(page, { blockScript = false, blockStylesheet = false, background = 'white', style = 'cards' } = {}) {
    await page.route(`${origin}/**`, (route) => {
        const url = new URL(route.request().url())
        if (url.pathname === '/vendor/aether-filtered-list/frontend/filtered-list.js') {
            return blockScript ? route.abort() : route.fulfill({ contentType: 'text/javascript', body: script })
        }

        if (url.pathname === '/vendor/aether-filtered-list/frontend/filtered-list.css') {
            return blockStylesheet ? route.abort() : route.fulfill({ contentType: 'text/css', body: stylesheet })
        }

        if (url.pathname === '/') {
            // The host theme paints `.bg-white` and `.bg-gray` and gives the grid Bootstrap's 15-pixel
            // gutters; stand in for both, so a narrow viewport leaves the block the width it has on a site
            const band = `<style>.uams-module { background-color: ${BACKGROUNDS[background]}; padding: 2rem 0; } .container-fluid, .col-12 { padding-inline: 15px; } body { margin: 0; font: 16px/1.5 sans-serif; }</style>`
            return route.fulfill({ contentType: 'text/html', body: pages[style].replace('</head>', `${band}</head>`) })
        }

        return route.fulfill({ status: 404, body: '' })
    })
    await page.goto(`${origin}/`, { waitUntil: 'networkidle' })
}

/**
 * A block on the page.
 *
 * @param {import('@playwright/test').Page} page The page.
 * @param {number} number 1 or 2.
 */
export function block(page, number) {
    return page.locator(`#filtered-list-${number}`)
}
