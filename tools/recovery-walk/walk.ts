/**
 * Walks the protected view in a real browser: a hovered link to task B is prefetched; losing the network hides the
 * page content at once; coming back online runs one full recovery visit that sends a recovery id, and the content
 * shows again only once the answer carrying that id is installed; the hovered link clicked after that asks the server
 * again instead of using the prefetched answer; a Back taken offline shows nothing kept until it is recovered. The
 * console stays clean, apart from the failed requests of the offline stretch.
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... TASK_A=12 TASK_B=13 \
 *       node --experimental-strip-types tools/recovery-walk/walk.ts
 *
 * Task A must link to task B (A waits on B, or B on A); JOURNAL_BACKUP_CODE signs in an account with two-step on.
 */
import assert from 'node:assert/strict';
import { type Browser, chromium, type Page } from 'playwright';

const RECOVERY_HEADER = 'x-journal-recovery';

const base = process.env.JOURNAL_URL ?? 'http://localhost:54700';
const email = required('JOURNAL_EMAIL');
const password = required('JOURNAL_PASSWORD');
const taskA = required('TASK_A');
const taskB = required('TASK_B');

const pageOfA = `${base}/tasks/${taskA}`;
const pageOfB = `${base}/tasks/${taskB}`;

function required(name: string): string {
    const value = process.env[name];
    assert.ok(value, `Set ${name} before the walk.`);

    return value;
}

/** A fresh browser context, signed in, that records every console error and page error it sees. */
async function signedInPage(browser: Browser, errors: string[]): Promise<Page> {
    const context = await browser.newContext({ viewport: { width: 1280, height: 800 } });
    const page = await context.newPage();
    page.on('console', (message) => {
        if (message.type() === 'error' && !message.text().includes('net::ERR_INTERNET_DISCONNECTED')) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(error.message));

    await page.goto(`${base}/login`);
    await page.getByLabel('Email').fill(email);
    await page.getByLabel('Password').fill(password);
    await page.getByRole('button', { name: 'Sign in' }).click();
    const backupCode = process.env.JOURNAL_BACKUP_CODE;
    if (backupCode) {
        await page.getByLabel('Backup code').fill(backupCode);
        await page.getByRole('button', { name: 'Sign in' }).click();
    }
    await page.waitForURL((url) => !url.pathname.startsWith('/login'));

    return page;
}

/** Whether the shell shows its page content. */
async function showsContent(page: Page): Promise<boolean> {
    return page.locator('main').isVisible();
}

async function walk(): Promise<void> {
    const browser = await chromium.launch();
    const errors: string[] = [];

    try {
        const page = await signedInPage(browser, errors);
        await page.goto(pageOfA);
        await page.goto(pageOfB);
        await page.goto(pageOfA);
        assert.ok(await showsContent(page), 'The first authorized document shows.');

        const linkToB = page.locator(`a[href="${pageOfB}"], a[href="/tasks/${taskB}"]`).first();
        const prefetched = page.waitForRequest((request) => request.headers().purpose === 'prefetch');
        await linkToB.hover();
        await prefetched;

        await page.context().setOffline(true);
        await page.waitForFunction(() => !document.querySelector('main')?.checkVisibility());
        assert.equal(await showsContent(page), false, 'Losing the connection hides the content at once.');

        const recovery = page.waitForRequest((request) => request.headers()[RECOVERY_HEADER] !== undefined);
        await page.context().setOffline(false);
        const recoveryRequest = await recovery;
        const recoveryId = recoveryRequest.headers()[RECOVERY_HEADER];
        const answer = await (await recoveryRequest.response())?.json();
        assert.equal(answer.props.recoveryId, recoveryId, 'The server echoes the recovery id.');
        await page.locator('main').waitFor({ state: 'visible' });

        const visits: string[] = [];
        page.on('request', (request) => {
            if (request.headers()['x-inertia'] === 'true' && request.headers().purpose !== 'prefetch') {
                visits.push(request.url());
            }
        });
        await linkToB.click();
        await page.waitForURL(pageOfB);
        assert.ok(visits.includes(pageOfB), 'The link hovered before the loss asks the server again.');
        assert.ok(await showsContent(page), 'The new page shows after its authorized visit.');

        await page.context().setOffline(true);
        await page.waitForFunction(() => !document.querySelector('main')?.checkVisibility());
        await page.goBack();
        assert.equal(await showsContent(page), false, 'A Back while offline shows nothing kept.');
        await page.context().setOffline(false);
        await page.waitForURL(pageOfA);
        await page.locator('main').waitFor({ state: 'visible' });
        await page.context().close();
    } finally {
        await browser.close();
    }

    assert.deepEqual(errors, [], 'The browser console stays clean.');
    console.log('Recovery walk passed.');
}

await walk();
