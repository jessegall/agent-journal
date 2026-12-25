/**
 * Presses the actions that are used most in a chat and prints what each one makes the browser load: the requests after
 * the press, the bytes they bring and how long the response took. It fails when an action brings the whole page, when what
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
const SENT = `Sent by the walk ${Date.now()}`;
const TYPED = "Half a message";
const WHOLE_PAGE = "the whole page";
const isOffline = process.env.WALK_OFFLINE === "yes";

/** What one action made the browser load. */
type Load = { action: string; tookMs: number; bytes: number; requests: string[] };

/** One action: the press, and the wait for what it changed to show. */
type Action = { name: string; press: (page: Page) => Promise<void>; shows: (page: Page) => Promise<void> };

const TASK_PAGE = `/tasks/${required("TASK")}`;
const SETTINGS_PAGE = "/settings/domains/tasks";

const newestMessage = (page: Page) => page.locator("[data-turn] article").last();
const composer = (page: Page) => page.locator("[data-chat-composer] textarea");
const switchOf = (page: Page) => page.getByRole("switch", { name: "Let agents choose tasks" });
const tabOf = (page: Page) => page.locator(`[data-chat-tab="${required("CHAT")}"]`);

/** Gives the newest message the reaction at this position among the choices. */
async function react(page: Page, position: number): Promise<void> {
    await newestMessage(page).hover();
    await newestMessage(page).locator("[data-chat-control=react]").click();
    await newestMessage(page).locator("[data-chat-reaction-choice]").nth(position).click();
}

const reactions = (page: Page, count: number) =>
    page.waitForFunction(
        (wanted) =>
            [...document.querySelectorAll("[data-turn] article")].at(-1)?.querySelectorAll("[data-chat-reaction]")
                .length === wanted,
        count,
    );

const CHAT_ACTIONS: Action[] = [
    {
        name: "send a message",
        press: async (page) => {
            await composer(page).fill(SENT);
            await page.keyboard.press("Enter");
        },
        shows: (page) => newestMessage(page).getByText(SENT).waitFor(),
    },
    {
        name: "react to a message",
        press: (page) => react(page, 0),
        shows: async (page) => void (await reactions(page, 1)),
    },
    {
        name: "pin the tab of the chat",
        press: async (page) => {
            await tabOf(page).click({ button: "right" });
            await page.getByRole("menuitem", { name: "Pin tab", exact: true }).click();
        },
        shows: async () => undefined,
    },
];

const CLOSE_CARD: Action = {
    name: "close a docked card",
    press: (page) => page.locator("[data-dock-close]").first().click(),
    shows: async () => undefined,
};

const START_TASK: Action = {
    name: "start a task",
    press: (page) => page.getByRole("button", { name: "Start", exact: true }).click(),
    shows: (page) => page.getByRole("button", { name: "Start", exact: true }).waitFor({ state: "detached" }),
};

const FLIP_SETTING: Action = {
    name: "flip a setting",
    press: (page) => switchOf(page).click(),
    shows: async () => undefined,
};

/** Opens the page and waits until it rests. */
async function open(page: Page, address: string): Promise<void> {
    await page.goto(`${base}${address}`);
    await page.waitForLoadState("networkidle");
    await page.waitForTimeout(SETTLE_MS);
}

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

    const responses = (await Promise.all(requests.map(responseOf))).filter((response) => response !== null);

    assert.ok(responses.length > 0, `${action.name} sends a request.`);

    if (!isOffline) {
        const whole = responses.filter(({ words }) => words.includes(WHOLE_PAGE));
        assert.deepEqual(whole, [], `${action.name} brings no whole page. Is there a live connection?`);
    }

    return {
        action: action.name,
        tookMs: Math.round(responses.slice(0, 2).reduce((sum, { took }) => sum + took, 0)),
        bytes: responses.reduce((sum, { bytes }) => sum + bytes, 0),
        requests: responses.map(({ words }) => words),
    };
}

type PageResponse = { words: string; bytes: number; took: number };

/** What the request brought; nothing for one that reads no page. */
async function responseOf(request: Request): Promise<PageResponse | null> {
    // The browser sends the headers again after a redirect, which only the full list shows.
    const headers = await request.allHeaders();

    if (headers["x-inertia"] !== "true") return null;

    const response = await request.response();
    const isRedirect = response !== null && response.status() >= 300 && response.status() < 400;
    const body = response === null || isRedirect ? "" : await response.text();
    const only = headers["x-inertia-partial-data"] ?? WHOLE_PAGE;
    const { requestStart, responseEnd } = request.timing();

    return {
        words: `${request.method()} ${new URL(request.url()).pathname} (${only}) ${body.length}`,
        bytes: body.length,
        took: Math.max(0, responseEnd - requestStart),
    };
}

function print({ action, tookMs, bytes, requests }: Load): void {
    console.log(`${action}: ${bytes} bytes, in ${tookMs} ms`);
    requests.forEach((request) => console.log(`    ${request}`));
}

const browser = await chromium.launch({ channel: process.env.WALK_BROWSER_CHANNEL });
const errors: string[] = [];

try {
    const page = await ownerPage(browser, errors);

    if (isOffline) await page.routeWebSocket(/\/app\//, (socket) => void socket.close());

    await open(page, `/chats/${required("CHAT")}`);
    await newestMessage(page).waitFor();

    for (const action of CHAT_ACTIONS) print(await loadOf(page, action));

    await tabOf(page).click({ button: "right" });
    await page.getByRole("menuitem", { name: "Unpin tab", exact: true }).waitFor();
    await page.keyboard.press("Escape");

    const card = page.locator("[data-dock-key]").first();
    const closed = await card.getAttribute("data-dock-key");
    print(await loadOf(page, CLOSE_CARD));
    assert.equal(await page.locator(`[data-dock-key="${closed}"]`).count(), 0, "The closed card is gone.");

    await composer(page).fill(TYPED);
    print(
        await loadOf(page, {
            name: "react while a message is half typed",
            press: (at) => react(at, 1),
            shows: async (at) => void (await reactions(at, 2)),
        }),
    );
    assert.equal(await composer(page).inputValue(), TYPED, "What was typed stays.");

    await open(page, TASK_PAGE);
    print(await loadOf(page, START_TASK));

    await open(page, SETTINGS_PAGE);
    const wasOn = await switchOf(page).getAttribute("aria-checked");
    print(await loadOf(page, FLIP_SETTING));
    assert.notEqual(await switchOf(page).getAttribute("aria-checked"), wasOn, "The switch shows its new side.");

    if (!isOffline) assertCleanConsole(errors);
} catch (error) {
    for (const open of browser.contexts().flatMap((context) => context.pages())) {
        await open.screenshot({ path: "storage/app/fast-actions-walk.png" });
    }

    throw error;
} finally {
    await browser.close();
}
