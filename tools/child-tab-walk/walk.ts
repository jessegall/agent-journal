/**
 * Walks a task's child tabs in a real browser and checks what each visit asks the server for: from task A's Logs its
 * Proofs tab is a sibling visit whose answer holds proofs and no layout; a link from task A to task B installs B's
 * whole page with its layout; and in a fresh browser a hovered Proofs tab is prefetched with the same selection, so
 * the click shows the heading and the proofs without another request. The browser console stays clean throughout.
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... TASK_A=12 TASK_B=13 \
 *       node --experimental-strip-types tools/child-tab-walk/walk.ts
 *
 * Task A must link to task B (A waits on B, or B on A); JOURNAL_BACKUP_CODE signs in an account with two-step on.
 */
import assert from 'node:assert/strict';
import { type Browser, chromium, type Page } from 'playwright';

const base = process.env.JOURNAL_URL ?? 'http://localhost:54700';
const email = required('JOURNAL_EMAIL');
const password = required('JOURNAL_PASSWORD');
const taskA = required('TASK_A');
const taskB = required('TASK_B');

const logsOfA = `${base}/tasks/${taskA}/logs`;
const proofsOfA = `${base}/tasks/${taskA}/proofs`;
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
        if (message.type() === 'error') errors.push(message.text());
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

/** The Inertia answer to a GET of this address, a prefetch or a real visit as asked. */
function responseAt(page: Page, url: string, prefetch: boolean) {
    return page.waitForResponse((response) => {
        const request = response.request();
        const headers = request.headers();

        return response.url() === url && request.method() === 'GET' && headers['x-inertia'] === 'true'
            && (headers.purpose === 'prefetch') === prefetch;
    });
}

/** Task A's Logs to its Proofs selects the tab's props only; task A to task B installs B's whole page. */
async function networkVisits(browser: Browser, errors: string[]): Promise<void> {
    const page = await signedInPage(browser, errors);
    // No prefetch here, so each click below waits for a real network visit.
    await page.route('**/*', (route) => (route.request().headers().purpose === 'prefetch' ? route.abort() : route.continue()));

    await page.goto(logsOfA);
    const arrived = responseAt(page, proofsOfA, false);
    await page.locator(`a[href="${proofsOfA}"], a[href="/tasks/${taskA}/proofs"]`).first().click();
    const sibling = await (await arrived).json();
    assert.ok(sibling.props.proofs !== undefined, 'The sibling visit holds the proofs.');
    assert.equal(sibling.props.layout, undefined, 'The sibling visit holds no layout.');
    await page.locator('[aria-label="Proofs"]').waitFor();

    await page.goto(`${base}/tasks/${taskA}`);
    const changed = responseAt(page, pageOfB, false);
    await page.locator(`a[href="${pageOfB}"], a[href="/tasks/${taskB}"]`).first().click();
    const other = await (await changed).json();
    assert.ok(other.props.layout !== undefined, "Task B's visit installs its layout.");
    assert.equal(String(other.props.target.number), taskB, "Task B's visit holds task B.");
    await page.context().close();
}

/** A hovered Proofs tab is prefetched with its selection, and the click shows it with no further request. */
async function prefetchedVisit(browser: Browser, errors: string[]): Promise<void> {
    const page = await signedInPage(browser, errors);
    await page.goto(logsOfA);
    const title = (await page.getByRole('heading').first().innerText()).trim();

    const cached = responseAt(page, proofsOfA, true);
    const proofsLink = page.locator(`a[href="${proofsOfA}"], a[href="/tasks/${taskA}/proofs"]`).first();
    await proofsLink.hover();
    const prefetched = await (await cached).json();
    assert.ok(prefetched.props.proofs !== undefined, 'The prefetch holds the proofs.');
    assert.equal(prefetched.props.layout, undefined, 'The prefetch holds no layout.');

    const visits: string[] = [];
    page.on('request', (request) => {
        if (request.headers()['x-inertia'] === 'true' && request.headers().purpose !== 'prefetch') visits.push(request.url());
    });
    await proofsLink.click();
    await page.waitForURL(proofsOfA);
    await page.getByRole('heading', { name: title }).waitFor();
    await page.locator('[aria-label="Proofs"]').waitFor();
    assert.deepEqual(visits, [], 'The click used the prefetched answer.');
    await page.context().close();
}

async function walk(): Promise<void> {
    const browser = await chromium.launch();
    const errors: string[] = [];

    try {
        await networkVisits(browser, errors);
        await prefetchedVisit(browser, errors);
    } finally {
        await browser.close();
    }

    assert.deepEqual(errors, [], 'The browser console stays clean.');
    console.log('Child tab walk passed.');
}

await walk();
