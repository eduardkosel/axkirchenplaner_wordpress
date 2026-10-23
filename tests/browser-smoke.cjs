/* Run against a disposable local site prepared by wp-integration.php.
 * Requires Playwright and an installed Chromium browser.
 */
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
(async () => {
    const base = process.env.KP_BASE || 'http://127.0.0.1:18085';
    assert(['127.0.0.1', 'localhost'].includes(new URL(base).hostname));
    const browser = await chromium.launch({ headless: true, ...(process.env.KP_BROWSER ? { executablePath: process.env.KP_BROWSER } : {}) });
    try {
        const page = await browser.newPage({ viewport: { width: 1280, height: 1000 } });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(base + '/wp-login.php');
        await page.locator('#user_login').fill(process.env.KP_USER || 'kp_test');
        await page.locator('#user_pass').fill(process.env.KP_PASSWORD || 'LocalTest-Only-2026');
        await Promise.all([page.waitForNavigation(), page.locator('#wp-submit').click()]);
        await page.goto(base + '/wp-admin/post-new.php?post_type=ax_kirchenplaner');
        await page.waitForLoadState('networkidle');
        assert.equal(await page.locator('.select2-container').count(), 9, 'Select2 fields missing');
        assert.equal(await page.evaluate(() => typeof jQuery.fn.fileTree), 'function');
        await page.goto(base + '/wp-admin/edit.php?post_type=ax_kirchenplaner&page=kirchenplaner_settings');
        await page.locator('[name=apiurl]').fill(base);
        await page.locator('[name=csslib]').selectOption('bootstrap3');
        await Promise.all([page.waitForNavigation(), page.locator('button[type=submit]').click()]);
        await page.goto(base + '/?page_id=' + (process.env.KP_PAGE_ID || '14'));
        await page.locator('.kirchenplaner strong').filter({ hasText: 'Testgottesdienst' }).first().waitFor();
        assert.equal(await page.locator('.kirchenplaner .clickable-row').count(), 1);
        await Promise.all([
            page.waitForResponse(r => r.url().includes('/api/index/') && decodeURIComponent(r.url()).includes('q_stichwort')),
            page.locator('.kirchenplaner input[placeholder="Suche"]').fill('Test')
        ]);
        await page.locator('.kirchenplaner button').filter({ hasText: 'Filter zurücksetzen' }).click();
        await page.locator('.kirchenplaner input[placeholder="Suche"]').evaluate(el => { if (el.value !== '') throw new Error('Reset failed'); });
        await page.locator('.kirchenplaner .clickable-row').first().click();
        await page.locator('.modal-dialog').waitFor();
        await page.locator('.modal-dialog .close').click();
        await page.locator('.modal-dialog').waitFor({ state: 'detached' });
        assert.deepEqual(errors, []);
        console.log(JSON.stringify({ base, checks: ['Select2', 'file tree script', 'settings UI', 'event listing', 'search request', 'reset filters', 'open and close modal'], errors }));
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
