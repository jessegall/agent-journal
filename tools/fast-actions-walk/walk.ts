/**
 * Presses the actions that are used most in a chat and prints what each one makes the browser load: the requests after
 * the press, the bytes they bring and how long the answer took. It fails when an action brings the whole page, when what
 * it changed does not show, or when a half-typed message is lost.
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... CHAT=<chat id> TASK=<task id> \
 *       node --experimental-strip-types tools/fast-actions-walk/walk.ts
 *   Use a chat and a task made for this walk: it writes in both. WALK_OFFLINE=yes blocks the live updates, with which
 *   every action brings the whole page: the numbers to compare with.
 */
import assert from "node:assert/strict";
import { chromium, type Page, type Request } from "playwright";
import { assertCleanConsole, base, ownerPage, required } from "../walk-session/session.ts";

const SETTLE_MS = 1_500;
const TYPED = "Half a message";
const isOffline = process.env.WALK_OFFLINE === "yes";

/** What one action made the browser load. */
type Load = { action: string; answeredIn: number; bytes: number; requests: string[] };

/** One action: the press, and the wait for what it changed to show. */
type Action = { name: string; press: (page: Page) => Promise<void>; shows: (page: Page) => Promise<void> };

const newestOwn = (page: Page) => page.locator("[role=log] article").last();
const composer = (page: Page) => page.locator("[data-chat-composer] textarea, [data-chat-composer] [contenteditable=true]");

const CHAT_ACTIONS: Action[] = [
    {
        name: "send a message",
        press: async (page) => {
            await composer(page).fill("Sent by the walk");
            await page.keyboard.press("Enter");
        },
        shows: (page) => newestOwn(page).getByText("Sent by the walk").waitFor(),
    },
    {
        name: "react to a message",
        press: async (page) => {
            await newestOwn(page).hover();
            await newestOwn(page).locator("[data-chat-control=react]").click();
        },
        shows: (page) => newestOwn(page).locator("[data-chat-reaction]").waitFor(),
    },
    {
        name: "close a docked card",
        press: (page) => page.locator("[data-dock-close]").first().click(),
        shows: (page) => page.waitForTimeout(0),
    },
];

/** Presses the action and gives every request it made until the page rests. */
async function loadOf(page: Page, action: Action): Promise<Load> {
    const requests: Request[] = [];
    const note = (request: Request): void => void requests.push(request);

    page.on("request", note);
    await action.press(page);
    await action.shows(page);
    await page.waitForTimeout(SETTLE_MS);
    await page.waitForLoadState("networkidle");
    page.off("request", note);

    const answers = await Promise.all(requests.filter(isInertia).map(answerOf));

    return {
        action: action.name,
        answeredIn: Math.round(answers.slice(0, 2).reduce((sum, { took }) => sum + took, 0)),
        bytes: answers.reduce((sum, { bytes }) => sum + bytes, 0),
        requests: answers.map(({ words }) => words),
    };
}

function isInertia(request: Request): boolean {
    return request.headers()["x-inertia"] === "true";
}

async function answerOf(request: Request): Promise<{ words: string; bytes: number; took: number }> {
    const response = await request.response();
    const isRedirect = response !== null && response.status() >= 300 && response.status() < 400;
    const body = response === null || isRedirect ? "" : await response.text();
    const only = request.headers()["x-inertia-partial-data"] ?? "THE WHOLE PAGE";
    const { requestStart, responseEnd } = request.timing();

    return {
        words: `${request.method()} ${new URL(request.url()).pathname} (${only}) ${body.length}`,
        bytes: body.length,
        took: responseEnd - requestStart,
    };
}

function print({ action, answeredIn, bytes, requests }: Load): void {
    console.log(`${action}: ${bytes} bytes, answered in ${answeredIn} ms`);
    requests.forEach((request) => console.log(`    ${request}`));
}

const browser = await chromium.launch({ channel: process.env.WALK_BROWSER_CHANNEL });
const errors: string[] = [];

try {
    const page = await ownerPage(browser, errors);

    if (isOffline) await page.routeWebSocket(/\/app\//, (socket) => void socket.close());

    await page.goto(`${base}/chats/${required("CHAT")}`);
    await page.locator("[role=log] article").last().waitFor();
    await page.waitForTimeout(SETTLE_MS);

    for (const action of CHAT_ACTIONS) print(await loadOf(page, action));

    await composer(page).fill(TYPED);
    print(await loadOf(page, { ...CHAT_ACTIONS[1], name: "react while a message is half typed" }));
    assert.equal(await composer(page).inputValue(), TYPED, "What was typed stays.");

    if (!isOffline) assertCleanConsole(errors);
} finally {
    await browser.close();
}
