// Run from an isolated checkout with playwright-core and a matching Chrome installation.
// Set CHROME_PATH for a custom binary, or use Playwright's installed Chromium.
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const { chromium } = require('playwright-core');

const origin = 'http://wpbu.test';
const assets = path.join(__dirname, '../wp-browser-update/trunk/assets');
const detector = 'update.min.js';
const display = 'update.show.wpbu.min.js';
const style = 'update.show.wpbu.css';
const debug = 'update.test.wpbu.js';

async function scenario(browser, options, check) {
    const {expectedCloses = 0, userAgent, ...settings} = options;
    const context = await browser.newContext({userAgent});
    const requests = new Set();
    const errors = [];
    let closes = 0;
    let updates = 0;
    try {
        await context.exposeBinding('countDismissal', () => { closes++; });
        await context.exposeBinding('countUpdate', () => { updates++; });
        await context.exposeBinding('reportViolation', (_, detail) => { errors.push(detail); });
        const config = {test: true, dont_show_debuginfo: true, reminder: 12, reminderClosed: 168,
            domain: origin, jsshowurl: '/' + display, l: 'en', ...settings};
        await context.route('**/*', async route => {
            const url = new URL(route.request().url());
            requests.add(url.href);
            if (url.origin !== origin) {
                errors.push('Unexpected request: ' + url.href);
                return route.abort();
            }
            const name = url.pathname.slice(1);
            if (!name) {
                return route.fulfill({contentType: 'text/html', headers: {
                    'Content-Security-Policy': "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:"
                }, body: '<!doctype html><link rel="stylesheet" href="/' + style + '"><body><script src="/options.js"></script><script src="/' + detector + '"></script></body>'});
            }
            if (name === 'options.js') {
                return route.fulfill({contentType: 'text/javascript', body:
                    'document.addEventListener("securitypolicyviolation", e => reportViolation(e.violatedDirective));' +
                    'window.$buoop=' + JSON.stringify(config) + ';window.$buoop.onclose=() => countDismissal();window.$buoop.onclick=() => countUpdate();'});
            }
            if ([style, display, detector, debug].includes(name)) {
                return route.fulfill({contentType: name === style ? 'text/css' : 'text/javascript', body: await fs.readFile(path.join(assets, name))});
            }
            return route.fulfill({contentType: 'text/plain', status: name === 'done' ? 200 : 404, body: name});
        });
        const page = await context.newPage();
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(origin);
        await page.locator('#buorg').waitFor();
        await check(page, context);
        assert.equal(closes, expectedCloses, 'Dismissal callbacks');
        assert.equal(updates, 0, 'Dismissal activated the update action');
        for (const asset of [style, detector, display]) assert.ok(requests.has(origin + '/' + asset), asset);
        if (settings.dont_show_debuginfo === false) assert.ok(requests.has(origin + '/' + debug), debug);
        assert.deepEqual(errors, []);
    } finally {
        await context.close();
    }
}

async function cookieHours(context, hours) {
    const cookie = (await context.cookies()).find(item => item.name === 'browserupdateorg');
    assert.equal(cookie?.value, 'pause');
    assert.ok(Math.abs(cookie.expires - Date.now() / 1000 - hours * 3600) < 10, 'Expiry for ' + hours + ' hours');
}

async function run(browser) {
    await scenario(browser, {
        test: false, required: {c: 152}, insecure: false, unsupported: false, expectedCloses: 1,
        userAgent: 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36'
    }, async (page, context) => {
        await page.getByRole('button', {name: 'Ignore', exact: true}).click();
        await cookieHours(context, 168);
        await page.reload();
        assert.equal(await page.evaluate(() => window._buorgres.notified), true);
        assert.equal(await page.locator('#buorg').count(), 0, 'Cookie did not suppress the notice');
        await context.clearCookies();
        await page.reload();
        await page.locator('#buorg').waitFor();
    });
    await scenario(browser, {dont_show_debuginfo: false}, async page => {
        await page.locator('#buorg .buorg-test').waitFor();
    });
    await scenario(browser, {no_permanent_hide: true, expectedCloses: 1}, async page => {
        await page.getByRole('button', {name: 'Ignore', exact: true}).click();
        assert.equal(await page.locator('#buorg').isVisible(), false);
    });
    for (const noclose of [false, true]) {
        for (const no_permanent_hide of [false, true]) {
            for (const reminderClosed of [0, 168]) {
                await scenario(browser, {noclose, no_permanent_hide, reminderClosed}, async (page, context) => {
                    assert.equal(await page.getByRole('button', {name: 'Ignore', exact: true}).count(), Number(!noclose && reminderClosed > 0));
                    assert.equal(await page.getByRole('button', {name: 'Never show again'}).count(), Number(!no_permanent_hide));
                    assert.equal(await page.locator('#buorgul').count(), 1);
                    await cookieHours(context, 12);
                });
            }
        }
    }
    for (const hours of [24, 25, 168]) {
        await scenario(browser, {reminderClosed: hours, expectedCloses: 1}, async (page, context) => {
            await page.getByRole('button', {name: 'Ignore', exact: true}).click();
            await cookieHours(context, hours);
            assert.equal(await page.locator('#buorg.buorg-confirmation').count(), Number(hours > 24));
            assert.equal(await page.locator('#buorg.buorg-hidden').count(), Number(hours <= 24));
            if (hours === 168) {
                const status = page.getByRole('status');
                assert.ok(await status.isVisible());
                assert.match(await status.innerText(), /\b7 days\b/);
                await page.locator('#buorg').waitFor({state: 'hidden', timeout: 12000});
            }
        });
    }
    for (const key of ['Enter', 'Space']) {
        await scenario(browser, {l: 'de', text: {bnever: ''}, noclose: true, reminderClosed: 0, expectedCloses: 1}, async (page, context) => {
            const control = page.getByRole('button', {name: 'Nie wieder anzeigen'});
            assert.equal(await control.textContent(), '');
            await page.locator('#buorgul').focus();
            await page.keyboard.press('Tab');
            assert.equal(await control.evaluate(element => element === document.activeElement), true);
            await page.keyboard.press(key);
            await cookieHours(context, 365 * 24);
            assert.equal(await page.locator('#buorg.buorg-hidden').count(), 1);
        });
    }
    for (const newwindow of [false, true]) {
        await scenario(browser, {url_permanent_hide: '/done', newwindow, expectedCloses: 1}, async (page, context) => {
            const link = page.getByRole('link', {name: 'Never show again'});
            await link.focus();
            if (newwindow) {
                const [popup] = await Promise.all([page.waitForEvent('popup'), page.keyboard.press('Enter')]);
                await popup.waitForURL(origin + '/done');
                assert.equal(new URL(page.url()).pathname, '/');
                assert.equal(await popup.evaluate(() => window.opener === null), true);
            } else {
                await Promise.all([page.waitForURL(origin + '/done'), page.keyboard.press('Enter')]);
            }
            await cookieHours(context, 365 * 24);
        });
    }
    for (const text of ['<a{ignore_but}>Later</a>', 'Browser %s: <a%s>Update</a>']) {
        await scenario(browser, {text, expectedCloses: 1}, async (page, context) => {
            assert.equal(await page.locator('#buorgpermanent').count(), 0);
            await page.locator('#buorga, #buorgig').click();
            await cookieHours(context, 168);
        });
    }
}

(async () => {
    const browser = await chromium.launch({executablePath: process.env.CHROME_PATH});
    try {
        await run(browser);
        console.log('Dismissal matrix, cookies, keyboard, URL targets, translations, legacy templates and local CSP passed.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
