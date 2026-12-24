import { resolve } from 'node:path'
import { expect, test } from '@playwright/test'
import { BACKGROUNDS, block, open, STYLES } from './page.js'

/**
 * The Filtered List block's stylesheet in Chromium, over the saved page of two blocks, on each
 * background a band can have. Each test runs with the script, so the form shows and the names are
 * buttons; the contrast and axe tests also open a details window.
 */
const axePath = resolve(import.meta.dirname, '../../node_modules/axe-core/axe.min.js')

/**
 * The WCAG contrast ratio of two colors as `getComputedStyle` gives them (`rgb()` or `rgba()`),
 * computed in the page.
 */
const contrastSource = `
    window.__contrast = (foreground, background) => {
        const channels = (color) => color.match(/[\\d.]+/g).slice(0, 3).map(Number)
        const luminance = (color) => {
            const [r, g, b] = channels(color).map((value) => {
                const c = value / 255
                return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4
            })
            return 0.2126 * r + 0.7152 * g + 0.0722 * b
        }
        const [high, low] = [luminance(foreground), luminance(background)].sort((a, b) => b - a)
        return (high + 0.05) / (low + 0.05)
    }
    window.__background = (element) => {
        for (let node = element; node; node = node.parentElement) {
            const color = getComputedStyle(node).backgroundColor
            const alpha = color.startsWith('rgba') ? Number(color.match(/[\\d.]+/g)[3]) : 1
            if (alpha === 1) {
                return color
            }
        }
        return 'rgb(255, 255, 255)'
    }
`

/**
 * Open a details window, as a visitor does. The table has none: its names link to their pages.
 *
 * @param {import('@playwright/test').Page} page The page.
 * @param {string} style The display style.
 */
async function openWindow(page, style = 'cards') {
    if (style === 'table') {
        return
    }

    await block(page, 1).getByRole('button', { name: 'Nursing (BSN)' }).click()
    await expect(page.getByRole('dialog', { name: 'Nursing (BSN)' })).toBeVisible()
}

for (const style of STYLES) {
for (const background of Object.keys(BACKGROUNDS)) {
    test.describe(`the ${style} style on the ${background} background`, () => {
        test.beforeEach(async ({ page }) => {
            await page.addInitScript(contrastSource)
            await open(page, { background, style })
        })

        test('every text meets 4.5:1, and control borders and the focus ring 3:1', async ({ page }) => {
            // Measure each visible text against what is behind it, in the list and in an open window
            const measure = () => page.evaluate(() => {
                const ratios = []
                for (const element of document.querySelectorAll('.uamsweb-filtered-list *')) {
                    const own = [...element.childNodes].some((node) => node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '')
                    if (!own || element.closest('[hidden], .sr-only') || element.getClientRects().length === 0) {
                        continue
                    }
                    const style = getComputedStyle(element)
                    ratios.push({ what: `text ${element.className || element.tagName.toLowerCase()}`, ratio: window.__contrast(style.color, window.__background(element)) })
                }
                for (const control of document.querySelectorAll('.uamsweb-filtered-list input:not([type="checkbox"]), .uamsweb-filtered-list select, .uamsweb-filtered-list__reset')) {
                    if (control.closest('[hidden]')) {
                        continue
                    }
                    const style = getComputedStyle(control)
                    ratios.push({ what: `border ${control.tagName.toLowerCase()}`, ratio: window.__contrast(style.borderTopColor, window.__background(control.parentElement)), border: true })
                }
                return ratios
            })
            const list = await measure()
            await openWindow(page, style)
            const inWindow = (await measure()).filter((entry) => !list.some((seen) => seen.what === entry.what && seen.ratio === entry.ratio))

            // Reach the search box from the keyboard and measure its focus ring against the band
            await page.keyboard.press('Escape')
            await expect(page.getByRole('dialog')).toHaveCount(0)
            await block(page, 1).getByRole('searchbox').focus()
            await page.keyboard.press('Shift+Tab')
            await page.keyboard.press('Tab')
            const ring = await page.evaluate(() => {
                const style = getComputedStyle(document.activeElement)
                return { width: Number.parseFloat(style.outlineWidth), ratio: window.__contrast(style.outlineColor, window.__background(document.activeElement.parentElement)) }
            })

            // Expect every text at 4.5:1 or more, every border at 3:1 or more, and a ring at least 2 pixels wide at 3:1 or more
            const entries = [...list, ...inWindow]
            expect(entries.length).toBeGreaterThan(20)
            for (const entry of entries) {
                expect(entry.ratio, entry.what).toBeGreaterThanOrEqual(entry.border ? 3 : 4.5)
            }
            expect(ring.width).toBeGreaterThanOrEqual(2)
            expect(ring.ratio).toBeGreaterThanOrEqual(3)

            // Report the lowest of each kind, for the record
            const lowest = (kind) => Math.min(...entries.filter((entry) => !!entry.border === kind).map((entry) => entry.ratio)).toFixed(2)
            test.info().annotations.push({ type: 'contrast', description: `${style}, ${background}: lowest text ${lowest(false)}:1, lowest border ${lowest(true)}:1, focus ring ${ring.ratio.toFixed(2)}:1` })
        })

        test('axe reports no violations, with the form shown and a window open', async ({ page }) => {
            // Run axe over the page as the script leaves it, then with a details window open
            await page.addScriptTag({ path: axePath })
            const run = () => page.evaluate(async () => {
                // The saved page holds only the blocks; the host's page carries the level-one heading
                const results = await window.axe.run(document, { rules: { 'page-has-heading-one': { enabled: false } } })
                return results.violations.flatMap((violation) => violation.nodes.map((node) => `${violation.id}: ${node.html}`))
            })
            const closed = await run()
            await openWindow(page, style)
            const opened = await run()

            // Expect none either way, color contrast included
            expect(closed).toEqual([])
            expect(opened).toEqual([])
        })
    })
}
}

for (const background of Object.keys(BACKGROUNDS)) {
    test.describe(`the stacked table on the ${background} background`, () => {
        // 600 pixels leaves each block well under 48em, so the table stacks
        test.use({ viewport: { width: 600, height: 900 } })

        test('stacks each row, labels each cell by its column, and axe reports no violations', async ({ page }) => {
            // Open the table and sort it, so a header carries aria-sort while hidden
            await open(page, { background, style: 'table' })
            await block(page, 1).locator('thead th[data-fl-sort="0"] button').evaluate((button) => button.click())

            // Expect the header row gone, rows as blocks, and each cell's label before its text
            const layout = await block(page, 1).evaluate((root) => ({
                head: getComputedStyle(root.querySelector('thead')).display,
                row: getComputedStyle(root.querySelector('tbody tr')).display,
                label: getComputedStyle(root.querySelector('tbody td'), '::before').content,
                empty: getComputedStyle(root.querySelector('tbody td:empty')).display,
            }))
            expect(layout).toEqual({ head: 'none', row: 'block', label: '"College: "', empty: 'none' })

            // Expect no violations, color contrast included
            await page.addScriptTag({ path: axePath })
            const violations = await page.evaluate(async () => {
                const results = await window.axe.run(document, { rules: { 'page-has-heading-one': { enabled: false } } })
                return results.violations.flatMap((violation) => violation.nodes.map((node) => `${violation.id}: ${node.html}`))
            })
            expect(violations).toEqual([])
        })
    })
}

test.describe('at 320 pixels wide', () => {
    test.use({ viewport: { width: 320, height: 640 } })

    for (const style of STYLES) {
    test(`nothing in the ${style} style scrolls sideways or clips, even under the WCAG text spacing override`, async ({ page }) => {
        // Open the page, then apply the text spacing WCAG 1.4.12 asks content to survive
        await open(page, { style })
        await page.addStyleTag({
            content: '* { line-height: 1.5 !important; letter-spacing: 0.12em !important; word-spacing: 0.16em !important; } p { margin-bottom: 2em !important; }',
        })

        // Expect the page no wider than the viewport, nothing in a block past the block's edges, and nothing clipped
        const overflow = () => page.evaluate(() => {
            const clipped = [...document.querySelectorAll('.uamsweb-filtered-list, .uamsweb-filtered-list *')]
                // A visually hidden caption is clipped on purpose, to a pixel, for screen readers
                .filter((element) => element.getClientRects().length > 0 && !element.classList.contains('sr-only') && element.scrollWidth > element.clientWidth + 1 && getComputedStyle(element).overflowX !== 'visible')
                .map((element) => element.className || element.tagName)
            const outside = [...document.querySelectorAll('.uamsweb-filtered-list *')]
                .filter((element) => {
                    if (element.getClientRects().length === 0 || element.closest('dialog')) {
                        return false
                    }
                    const box = element.getBoundingClientRect()
                    const edges = element.closest('.uamsweb-filtered-list').getBoundingClientRect()
                    return box.left < edges.left - 1 || box.right > edges.right + 1
                })
                .map((element) => element.className || element.tagName)
            return { width: document.documentElement.scrollWidth, clipped, outside }
        })
        expect(await overflow()).toEqual({ width: 320, clipped: [], outside: [] })

        // Expect the items in one column
        const lefts = await block(page, 1).locator('[data-fl-card]').evaluateAll((cards) => cards.map((card) => Math.round(card.getBoundingClientRect().left)))
        expect(new Set(lefts).size).toBe(1)

        // Expect the same with a details window open
        if (style !== 'table') {
            await openWindow(page, style)
            const dialog = await page.getByRole('dialog').evaluate((element) => {
                const box = element.getBoundingClientRect()
                return { left: box.left >= 0, right: box.right <= document.documentElement.clientWidth, wide: element.scrollWidth <= element.clientWidth + 1 }
            })
            expect(dialog).toEqual({ left: true, right: true, wide: true })
        }
    })
    }
})

test.describe('the hover shadow', () => {
    test('shows on a card under the pointer', async ({ page }) => {
        // Hover a card
        await open(page)
        const card = block(page, 1).locator('[data-fl-card]').first()
        await card.hover()

        // Expect a shadow and a transition
        await expect.poll(() => card.evaluate((element) => getComputedStyle(element).boxShadow)).not.toBe('none')
        expect(await card.evaluate((element) => getComputedStyle(element).transitionDuration)).toBe('0.2s')
    })

    test('is off under reduced motion', async ({ page }) => {
        // Ask for reduced motion, then hover a card
        await page.emulateMedia({ reducedMotion: 'reduce' })
        await open(page)
        const card = block(page, 1).locator('[data-fl-card]').first()
        await card.hover()

        // Expect no shadow and nothing to animate
        expect(await card.evaluate((element) => [getComputedStyle(element).boxShadow, getComputedStyle(element).transitionProperty])).toEqual(['none', 'none'])
    })
})

test('forced colors keep every control visible', async ({ page }) => {
    // Turn forced colors on and open a window, so its close button shows too
    await page.emulateMedia({ forcedColors: 'active' })
    await open(page)
    await openWindow(page)

    // Expect every visible control drawn with a border, or as a native checkbox, and the name buttons underlined
    const controls = await page.evaluate(() => [...document.querySelectorAll('.uamsweb-filtered-list input, .uamsweb-filtered-list select, .uamsweb-filtered-list button')]
        .filter((element) => element.getClientRects().length > 0)
        .map((element) => {
            const style = getComputedStyle(element)
            const kind = element.type === 'checkbox' ? 'checkbox' : element.className || element.tagName
            const drawn = element.type === 'checkbox'
                ? style.appearance !== 'none'
                : element.classList.contains('uamsweb-filtered-list__open')
                    ? style.textDecorationLine.includes('underline')
                    : Number.parseFloat(style.borderTopWidth) > 0 && style.borderTopStyle !== 'none'
            return { kind, drawn }
        }))
    expect(controls.length).toBeGreaterThan(10)
    expect(controls.filter((control) => !control.drawn)).toEqual([])
    expect(controls.some((control) => control.kind === 'uamsweb-filtered-list__close')).toBe(true)
})

test('print shows every card with its description and link, and no form', async ({ page }) => {
    // Filter the first block down to one card, then print
    await open(page)
    await block(page, 1).getByRole('combobox', { name: 'College' }).selectOption({ label: 'College of Medicine' })
    await expect(block(page, 1).locator('[data-fl-card]:visible')).toHaveCount(1)
    await page.emulateMedia({ media: 'print' })

    // Expect all six cards, all four descriptions and links, and the form and name buttons gone
    await expect(page.locator('[data-fl-card]:visible')).toHaveCount(6)
    await expect(page.locator('.uamsweb-filtered-list__card .uamsweb-filtered-list__description:visible')).toHaveCount(4)
    await expect(page.locator('.uamsweb-filtered-list__card .uamsweb-filtered-list__cta:visible')).toHaveCount(4)
    await expect(page.locator('[data-fl-filters]:visible')).toHaveCount(0)
    await expect(page.locator('[data-fl-open]:visible')).toHaveCount(0)
})

test('without the stylesheet, the page still works', async ({ page }) => {
    // Refuse the stylesheet
    await open(page, { blockStylesheet: true })

    // Expect the script to run all the same: the form shows and filtering works
    await block(page, 1).getByRole('combobox', { name: 'College' }).selectOption({ label: 'College of Medicine' })
    await expect(block(page, 1).getByRole('status')).toHaveText('Showing 1 of 3 programs')
})
