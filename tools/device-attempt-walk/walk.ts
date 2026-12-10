/**
 * Walks the GitHub device sign-in form with its begin, poll and cancel requests answered by the walk: an unreadable reply
 * stops the loop and offers Retry, a refused poll ends or reports, Cancel during a scheduled retry stops every poll, a
 * reply that lands after the form is gone changes nothing, and two tabs keep separate attempt ids.
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... \
 *       DEVICE_PAGE_URL=http://localhost:54700/connections/projects node --experimental-strip-types tools/device-attempt-walk/walk.ts
 *   DEVICE_PAGE_URL is the Projects page; its Add project dialog offers "Sign in with GitHub" while no GitHub account
 *   is connected and GITHUB_OAUTH_CLIENT_ID is set.
 */
import assert from "node:assert/strict";
import { type Browser, chromium, type Page, type Request, type Route } from "playwright";
import { assertCleanConsole, ownerPage, required } from "../walk-session/session.ts";

const BEGIN_PATH = /\/integrations\/github\/sign-in$/;
const POLL_PATH = /\/integrations\/github\/sign-in\/poll$/;
const CANCEL_PATH = /\/integrations\/github\/sign-in\/cancel$/;
const FIRST_ATTEMPT = "11111111-1111-4111-8111-111111111111";
const SECOND_ATTEMPT = "22222222-2222-4222-8222-222222222222";
const EXPECTED_STATUS_ERROR = /server responded with a status of (410|422|503)/;

const devicePage = required("DEVICE_PAGE_URL");

/** What the walk saw the form send: the attempt id of each poll and of each cancel. */
type Sent = { polls: string[]; cancels: string[] };

function attemptIdOf(request: Request): string {
    const body: unknown = request.postDataJSON();

    return typeof body === "object" && body !== null && "attemptId" in body && typeof body.attemptId === "string"
        ? body.attemptId
        : "";
}

function json(route: Route, body: object, status = 200): Promise<void> {
    return route.fulfill({ status, contentType: "application/json", body: JSON.stringify(body) });
}

/** Replies to begin with one attempt, records every poll and cancel, and lets the walk reply to each poll. */
async function stubDevice(
    page: Page,
    attemptId: string,
    waitSeconds: number,
    answerPoll: (route: Route) => Promise<void>,
): Promise<Sent> {
    const sent: Sent = { polls: [], cancels: [] };

    await page.route(BEGIN_PATH, (route) => json(route, {
        attemptId,
        userCode: "WDJB-MJHT",
        verificationAddress: "https://github.com/login/device",
        waitSeconds,
    }));
    await page.route(POLL_PATH, async (route) => {
        sent.polls.push(attemptIdOf(route.request()));
        await answerPoll(route);
    });
    await page.route(CANCEL_PATH, async (route) => {
        sent.cancels.push(attemptIdOf(route.request()));
        await route.fulfill({ status: 204 });
    });

    return sent;
}

async function openForm(page: Page): Promise<void> {
    await page.goto(devicePage);
    await page.getByRole("button", { name: "Add project" }).first().click();
    await page.locator('[data-way="repository"]').first().click();
    await page.locator('[data-option="sign-in"]').click();
    await page.getByText("Waiting for GitHub…").waitFor({ state: "visible" });
}

async function until(isDone: () => boolean, message: string): Promise<void> {
    const deadline = Date.now() + 15_000;
    while (!isDone()) {
        assert.ok(Date.now() < deadline, message);
        await new Promise((resolve) => setTimeout(resolve, 100));
    }
}

async function pause(page: Page, milliseconds: number): Promise<void> {
    await page.waitForTimeout(milliseconds);
}

async function otherTab(page: Page, errors: string[]): Promise<Page> {
    const tab = await page.context().newPage();
    tab.on("console", (message) => message.type() === "error" && errors.push(message.text()));
    tab.on("pageerror", (error) => errors.push(error.message));

    return tab;
}

async function walkUnreadableReply(browser: Browser, errors: string[]): Promise<void> {
    const page = await ownerPage(browser, errors);
    const sent = await stubDevice(page, FIRST_ATTEMPT, 1, (route) => json(route, {}));

    await openForm(page);
    await page.getByText("sent an answer the journal could not read").waitFor({ state: "visible" });
    await page.getByRole("button", { name: "Retry" }).waitFor({ state: "visible" });
    await pause(page, 3_500);
    assert.equal(sent.polls.length, 1, "An empty reply starts no automatic loop: one poll over several intervals.");

    await page.getByRole("button", { name: "Retry" }).click();
    await until(() => sent.polls.length === 2, "Retry sends the next poll.");
    await pause(page, 3_500);
    assert.equal(sent.polls.length, 2, "Retry sends one poll and again no loop follows.");
    await page.context().close();
}

async function walkRefusedReply(browser: Browser, errors: string[]): Promise<void> {
    const invalid = await ownerPage(browser, errors);
    const invalidSent = await stubDevice(invalid, FIRST_ATTEMPT, 1, (route) => json(
        route,
        { message: "The attempt is invalid.", errors: { attemptId: ["The attempt is invalid."] } },
        422,
    ));
    await openForm(invalid);
    await invalid.getByText("This sign-in is no longer valid.").waitFor({ state: "visible" });
    await invalid.getByRole("button", { name: "Start again" }).waitFor({ state: "visible" });
    await pause(invalid, 3_000);
    assert.equal(invalidSent.polls.length, 1, "A 422 reply shows its message and sends no further poll.");
    await invalid.context().close();

    const gone = await ownerPage(browser, errors);
    const goneSent = await stubDevice(gone, FIRST_ATTEMPT, 1, (route) => json(route, {}, 410));
    await openForm(gone);
    await gone.getByText("This GitHub sign-in has ended.").waitFor({ state: "visible" });
    await pause(gone, 3_000);
    assert.equal(goneSent.polls.length, 1, "A 410 reply ends the sign-in and sends no further poll.");
    await gone.context().close();
}

async function walkCancelDuringRetry(browser: Browser, errors: string[]): Promise<void> {
    const page = await ownerPage(browser, errors);
    const sent = await stubDevice(page, FIRST_ATTEMPT, 2, (route) => json(route, {}, 503));

    await openForm(page);
    await until(() => sent.polls.length === 1, "The first poll goes out.");
    await pause(page, 300);
    await page.getByText("Waiting for GitHub…").waitFor({ state: "visible" });
    await page.getByRole("button", { name: "Other ways to connect" }).click();
    await until(() => sent.cancels.length === 1, "Leaving sends the cancel.");
    assert.deepEqual(sent.cancels, [FIRST_ATTEMPT], "The cancel names the attempt that was waiting.");

    await pause(page, 5_000);
    assert.equal(sent.polls.length, 1, "No poll goes out after the cancel, though a retry was scheduled.");
    assert.equal(sent.cancels.length, 1, "The cancel goes out once.");
    await page.getByRole("navigation", { name: "Ways to connect GitHub" }).waitFor({ state: "visible" });
    await page.context().close();
}

/** The address of a link on the page that leads to another page, taken in the app by clicking it. */
async function leaveByLink(page: Page): Promise<void> {
    await page.getByRole("button", { name: "Close" }).first().click();
    await page.locator("[data-add-project-dialog]").waitFor({ state: "detached" });
    const here = new URL(page.url()).pathname;
    const target = await page.evaluate((current) => {
        const links = [...document.querySelectorAll<HTMLAnchorElement>("a[href^='/']")];

        return links.map((link) => link.getAttribute("href") ?? "").find((href) => new URL(href, location.origin).pathname !== current);
    }, here);
    assert.ok(target, "The page has a link to leave by.");
    await page.locator(`a[href="${target}"]`).first().click();
    await page.waitForURL((url) => url.pathname !== here);
    await page.waitForLoadState("networkidle");
}

async function walkLateSuccess(browser: Browser, errors: string[]): Promise<void> {
    const page = await ownerPage(browser, errors);
    const held: { route?: Route } = {};
    const sent = await stubDevice(page, FIRST_ATTEMPT, 1, async (route) => {
        held.route = route;
    });

    await openForm(page);
    await until(() => held.route !== undefined, "The poll is on its way and held.");
    await leaveByLink(page);

    const later: string[] = [];
    page.on("request", (request) => {
        const isVisit = request.headers()["x-inertia"] === "true";
        const isDevice = POLL_PATH.test(request.url()) || CANCEL_PATH.test(request.url());
        if (isVisit || isDevice) later.push(request.url());
    });
    try {
        await held.route?.fulfill({
            status: 200,
            contentType: "application/json",
            body: JSON.stringify({ isConnected: true, waitSeconds: 0, error: null }),
        });
    } catch {
        // The form already withdrew the held poll, so the browser has nothing left to answer.
    }
    await pause(page, 3_000);

    assert.deepEqual(later, [], "A success that lands after the form is gone sends no reload, poll or cancel.");
    assert.equal(sent.polls.length, 1, "Only the one poll before leaving was ever sent.");
    assert.equal(await page.getByText("Connecting your GitHub account…").count(), 0, "The late success shows nothing.");
    await page.context().close();
}

async function walkTwoTabs(browser: Browser, errors: string[]): Promise<void> {
    const first = await ownerPage(browser, errors);
    const second = await otherTab(first, errors);
    const stillWaiting = (route: Route): Promise<void> => json(route, { isConnected: false, waitSeconds: 1, error: null });
    const firstSent = await stubDevice(first, FIRST_ATTEMPT, 1, stillWaiting);
    const secondSent = await stubDevice(second, SECOND_ATTEMPT, 1, stillWaiting);

    await openForm(first);
    await openForm(second);
    await until(() => firstSent.polls.length >= 2 && secondSent.polls.length >= 2, "Both tabs poll.");
    assert.ok(firstSent.polls.every((id) => id === FIRST_ATTEMPT), "The first tab polls only the first attempt.");
    assert.ok(secondSent.polls.every((id) => id === SECOND_ATTEMPT), "The second tab polls only the second attempt.");

    await first.getByRole("button", { name: "Other ways to connect" }).click();
    await until(() => firstSent.cancels.length === 1, "The first tab cancels.");
    assert.deepEqual(firstSent.cancels, [FIRST_ATTEMPT], "The cancel names the first tab's attempt.");
    assert.deepEqual(secondSent.cancels, [], "The second tab's attempt is not cancelled.");

    const secondBefore = secondSent.polls.length;
    const firstBefore = firstSent.polls.length;
    await pause(second, 3_000);
    assert.ok(secondSent.polls.length > secondBefore, "The second tab keeps polling.");
    assert.ok(secondSent.polls.every((id) => id === SECOND_ATTEMPT), "The second tab still polls only the second attempt.");
    assert.equal(firstSent.polls.length, firstBefore, "The first tab stops polling.");
    await second.getByText("Waiting for GitHub…").waitFor({ state: "visible" });
    await first.context().close();
}

async function walk(): Promise<void> {
    const browser = await chromium.launch();
    const errors: string[] = [];

    try {
        await walkUnreadableReply(browser, errors);
        await walkRefusedReply(browser, errors);
        await walkCancelDuringRetry(browser, errors);
        await walkLateSuccess(browser, errors);
        await walkTwoTabs(browser, errors);
    } finally {
        await browser.close();
    }

    assertCleanConsole(errors.filter((message) => !EXPECTED_STATUS_ERROR.test(message)));
    console.log("Device attempt walk passed.");
}

await walk();
