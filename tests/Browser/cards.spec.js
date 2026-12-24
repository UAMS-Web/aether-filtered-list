// cspell:ignore networkidle
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { expect, test } from '@playwright/test'

/**
 * The Filtered List block's script in Chromium, over the page `tests/Integration/CardsStyleTest.php`
 * renders: a block with checkbox filters and a block with dropdowns, each holding Medicine,
 * Nursing and Pharmacy. Nursing and Pharmacy have details windows; Medicine has none.
 */
const root = resolve(import.meta.dirname, '../..')
const page = readFileSync(resolve(root, 'tests/Fixtures/a11y/cards.html'), 'utf8')
const script = readFileSync(resolve(root, 'resources/dist/frontend/filtered-list.js'), 'utf8')
const origin = 'http://localhost'

/**
 * Serve the saved page and the built script, or block the script.
 *
 * @param {import('@playwright/test').Page} browserPage The page.
 * @param {{ blockScript?: boolean }} options Whether to block the script.
 */
async function open(browserPage, { blockScript = false } = {}) {
    await browserPage.route(`${origin}/**`, (route) => {
        const url = new URL(route.request().url())
        if (url.pathname === '/vendor/aether-filtered-list/frontend/filtered-list.js') {
            return blockScript ? route.abort() : route.fulfill({ contentType: 'text/javascript', body: script })
        }

        if (url.pathname === '/') {
            return route.fulfill({ contentType: 'text/html', body: page })
        }

        return route.fulfill({ status: 404, body: '' })
    })
    await browserPage.goto(`${origin}/`, { waitUntil: 'networkidle' })
}

/**
 * A block on the page.
 *
 * @param {import('@playwright/test').Page} browserPage The page.
 * @param {number} number 1 or 2.
 */
function block(browserPage, number) {
    return browserPage.locator(`#filtered-list-${number}`)
}

test.describe('the details window', () => {
    test.beforeEach(async ({ page: browserPage }) => {
        await open(browserPage)
    })

    test('opens with focus on its title, keeps Tab inside, closes on Escape and returns focus', async ({ page: browserPage }) => {
        // Open Nursing's window from its name button
        const nursing = block(browserPage, 1).locator('[data-fl-card]').nth(1)
        const opener = nursing.getByRole('button', { name: 'Nursing (BSN)' })
        const dialog = browserPage.getByRole('dialog', { name: 'Nursing (BSN)' })
        await opener.click()

        // Expect it open as a modal, with focus on its title
        await expect(dialog).toBeVisible()
        await expect(dialog.getByRole('heading', { name: 'Nursing (BSN)' })).toBeFocused()

        // Tab past the link wraps to the close button, and Shift+Tab from it wraps back
        const link = dialog.getByRole('link', { name: 'Visit the page for Nursing (BSN)' })
        const close = dialog.getByRole('button', { name: 'Close' })
        await browserPage.keyboard.press('Tab')
        await expect(link).toBeFocused()
        await browserPage.keyboard.press('Tab')
        await expect(close).toBeFocused()
        await browserPage.keyboard.press('Shift+Tab')
        await expect(link).toBeFocused()

        // Focus never leaves the window, however often Tab is pressed
        for (let press = 0; press < 6; press++) {
            await browserPage.keyboard.press('Tab')
            expect(await dialog.evaluate((element) => element.contains(document.activeElement))).toBe(true)
        }

        // Escape closes it and focus returns to the button that opened it
        await browserPage.keyboard.press('Escape')
        await expect(dialog).toBeHidden()
        await expect(opener).toBeFocused()
    })

    test('closes from its close button and returns focus to the card that opened it', async ({ page: browserPage }) => {
        // Open Pharmacy's window from the keyboard, and close it with its button
        const opener = block(browserPage, 2).getByRole('button', { name: 'Pharmacy (PharmD)' })
        await opener.focus()
        await browserPage.keyboard.press('Enter')
        const dialog = browserPage.getByRole('dialog', { name: 'Pharmacy (PharmD)' })
        await expect(dialog).toBeVisible()
        await dialog.getByRole('button', { name: 'Close' }).click()

        // Expect it closed and focus on Pharmacy's button in the second block
        await expect(dialog).toBeHidden()
        await expect(opener).toBeFocused()
    })
})

test.describe('the search and filters', () => {
    test.beforeEach(async ({ page: browserPage }) => {
        await open(browserPage)
    })

    test('announce the new count after filtering and never move focus', async ({ page: browserPage }) => {
        // Type in the first block's search box
        const first = block(browserPage, 1)
        const search = first.getByRole('searchbox', { name: 'Search programs' })
        const status = first.getByRole('status')
        await search.pressSequentially('nurs')

        // Expect the count to change after the pause, in the status region, with focus still in the box
        await expect(status).toHaveText('Showing 1 of 3 programs')
        await expect(search).toBeFocused()
        await expect(first.locator('[data-fl-card]:visible')).toHaveCount(1)

        // Tick a box: the count changes and focus stays on the box
        await search.fill('')
        const online = first.getByRole('checkbox', { name: 'Online' })
        await online.check()
        await expect(status).toHaveText('Showing 1 of 3 programs')
        await expect(online).toBeFocused()
    })

    test('filter several blocks on one page independently', async ({ page: browserPage }) => {
        // Filter each block differently
        await block(browserPage, 1).getByRole('combobox', { name: 'College' }).selectOption({ label: 'College of Medicine' })
        await block(browserPage, 2).getByRole('combobox', { name: 'Format' }).selectOption({ label: 'Online' })

        // Expect each block to show its own result
        await expect(block(browserPage, 1).locator('[data-fl-card]:visible [data-fl-name]')).toHaveText(['Medicine (MD)'])
        await expect(block(browserPage, 2).locator('[data-fl-card]:visible')).toHaveCount(1)
        await expect(block(browserPage, 2).getByRole('button', { name: 'Nursing (BSN)' })).toBeVisible()
        await expect(block(browserPage, 1).getByRole('status')).toHaveText('Showing 1 of 3 programs')
        await expect(block(browserPage, 2).getByRole('status')).toHaveText('Showing 1 of 3 programs')
    })

    test('leave hidden cards out of the tab order', async ({ page: browserPage }) => {
        // Filter the first block to Medicine, which has no button, then Tab from its college dropdown
        const college = block(browserPage, 1).getByRole('combobox', { name: 'College' })
        await college.selectOption({ label: 'College of Medicine' })

        // Expect Nursing and Pharmacy hidden, and Tab through the rest of the page never to stop in them
        await expect(block(browserPage, 1).locator('[data-fl-card][hidden]')).toHaveCount(2)
        await college.focus()
        let reachedSecondBlock = false
        for (let press = 0; press < 20 && !reachedSecondBlock; press++) {
            await browserPage.keyboard.press('Tab')
            expect(await browserPage.evaluate(() => document.activeElement?.closest('[data-fl-card][hidden]') ?? null)).toBeNull()
            reachedSecondBlock = await browserPage.evaluate(() => document.activeElement?.closest('#filtered-list-2') !== null)
        }

        // The walk ended by leaving the first block, so every stop in it was checked
        expect(reachedSecondBlock).toBe(true)
    })
})

test('with the script blocked, every card, description and link shows', async ({ page: browserPage }) => {
    // Load the page with the script request refused
    await open(browserPage, { blockScript: true })

    // Expect all six cards, the four descriptions and links, and no form or name buttons
    await expect(browserPage.locator('[data-fl-card]:visible')).toHaveCount(6)
    await expect(browserPage.locator('.uamsweb-filtered-list__description:visible')).toHaveCount(4)
    await expect(browserPage.getByRole('link', { name: /^Visit the page for / })).toHaveCount(4)
    await expect(browserPage.locator('[data-fl-filters]:visible')).toHaveCount(0)
    await expect(browserPage.locator('[data-fl-open]:visible')).toHaveCount(0)
    await expect(browserPage.getByRole('status').first()).toHaveText('3 programs')
})

// cspell:ignore nurs
