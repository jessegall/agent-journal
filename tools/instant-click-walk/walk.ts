/**
 * Walks the clicks of the journal while every change and every Inertia answer is held 2 seconds, at a computer's and a
 * phone's width, and fails when a click shows nothing within 100 ms. The record steps end by deleting the task.
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... \
 *       THROWAWAY_TASK_ID=<id of a task made for this walk> \
 *       node --experimental-strip-types tools/instant-click-walk/walk.ts
 *   Make a new throwaway task for every run: the walk deletes it at its computer's width. WALK_BROWSER_CHANNEL=chrome
 *   uses the installed Chrome instead of Playwright's own browser.
 */
import assert from "node:assert/strict";
import { type Browser, chromium, type Page, type Route } from "playwright";
import { assertCleanConsole, base, ownerPage, required } from "../walk-session/session.ts";

const HELD_MILLISECONDS = 2_000;
const AT_ONCE_MILLISECONDS = 100;
const SETTLE_MILLISECONDS = 4_000;
const PHONE = { width: 390, height: 844 };
const ASSET = /\.(js|ts|vue|css|png|svg|woff2?)$|^\/(@|resources|node_modules|build)/;

/** One click: the page it starts on, what to do before it, and the click itself. */
type Click = {
    name: string;
    path: string;
    prepare?: (page: Page, isPhone: boolean) => Promise<void>;
    click: (page: Page) => Promise<void>;
};

const sideMenu = async (page: Page, isPhone: boolean): Promise<void> => {
    if (!isPhone) return;

    await page.getByRole("button", { name: "Pages" }).first().click();
    await page.waitForTimeout(500);
};
const button = (name: string) => (page: Page) => page.getByRole("button", { name }).first().click();
const firstRow = (page: Page) => page.locator("[data-list-page-row]").first().click();

const PAGE_CLICKS: Click[] = [
    { name: "new task dialog", path: "/tasks", click: button("New task") },
    { name: "filter menu", path: "/tasks", click: button("Filter") },
    { name: "next list page", path: "/tasks", click: button("Next") },
    { name: "open a task", path: "/tasks", click: firstRow },
    { name: "search", path: "/tasks", click: button("Search") },
    {
        name: "notifications",
        path: "/tasks",
        prepare: sideMenu,
        click: (page) => page.locator("[data-notification-bell]:visible").first().click(),
    },
    { name: "account menu", path: "/tasks", prepare: sideMenu, click: button("Your account") },
    {
        name: "side menu link",
        path: "/tasks",
        prepare: sideMenu,
        click: (page) => page.getByRole("link", { name: "Projects" }).first().click(),
    },
    { name: "open a project", path: "/projects", click: firstRow },
    {
        name: "open an account",
        path: "/accounts",
        click: (page) => page.locator("[data-account-open]").first().click(),
    },
    { name: "start a toolkit", path: "/toolkits", click: (page) => page.locator("[data-way-card]").first().click() },
    { name: "new script", path: "/scripts", click: button("New script") },
    {
        name: "settings part",
        path: "/settings",
        click: (page) => page.locator('a[href*="/settings/"]').first().click(),
    },
    { name: "open a document", path: "/documents", click: firstRow },
    { name: "add a user", path: "/users", click: button("Add someone") },
    { name: "page menu", path: "/tasks", click: (page) => page.locator("main [data-item-menu]").first().click() },
];

/** The clicks on the throwaway task; deleting it comes last and only at a computer's width. */
function recordClicks(taskId: string, isPhone: boolean): Click[] {
    const path = `/tasks/${taskId}`;
    const setting = (label: string, choice: number) => ({
        name: label.toLowerCase(),
        path,
        prepare: async (page: Page) => {
            await page
                .getByRole("button", { name: new RegExp(`^${label}`) })
                .first()
                .click();
        },
        click: (page: Page) => page.getByRole("menuitemradio").or(page.getByRole("menuitem")).nth(choice).click(),
    });
    const clicks: Click[] = [
        setting("Priority", 3),
        setting("Complexity", 1),
        { name: "comment", path, click: (page) => page.locator("[data-reader-part-action]").first().click() },
        { name: "start", path, click: (page) => page.locator("[data-reader-primary]").first().click() },
    ];
    if (isPhone) return clicks;

    return [
        ...clicks,
        { name: "close record", path, click: (page) => page.locator("[data-record-close]").first().click() },
        {
            name: "delete",
            path,
            prepare: async (page) => {
                await page
                    .getByRole("button", { name: /^More actions for (?!Tasks?\b)/ })
                    .first()
                    .click();
                await page
                    .getByRole("menuitem", { name: /^Delete/ })
                    .first()
                    .click();
                await page.waitForTimeout(500);
            },
            click: (page) => page.getByRole("alertdialog").getByRole("button", { name: "Delete" }).click(),
        },
    ];
}

/** Holds every change and every Inertia answer, so what shows within 100 ms is what the browser did by itself. */
async function holdAnswers(page: Page): Promise<void> {
    await page.route(
        (url) => url.href.startsWith(base) && !ASSET.test(url.pathname),
        async (route: Route) => {
            const request = route.request();
            if (request.method() !== "GET" || request.headers()["x-inertia"]) {
                await new Promise((resolve) => setTimeout(resolve, HELD_MILLISECONDS));
            }
            await route.continue().catch(() => undefined);
        },
    );
}

/** How many changes the page made within 100 ms of the click, a field that takes the focus among them. */
async function changesAfter(page: Page, isPhone: boolean, click: Click): Promise<number> {
    await page.goto(`${base}${click.path}`, { waitUntil: "domcontentloaded" });
    await page.waitForTimeout(SETTLE_MILLISECONDS);
    await click.prepare?.(page, isPhone);
    await page.evaluate(() => {
        const counted = window as unknown as { changes: number };
        counted.changes = 0;
        new MutationObserver((changes) => (counted.changes += changes.length)).observe(document.body, {
            subtree: true,
            childList: true,
            attributes: true,
            characterData: true,
        });
        document.addEventListener("focusin", () => (counted.changes += 1));
    });
    const started = Date.now();
    await click.click(page);
    await page.waitForTimeout(Math.max(0, AT_ONCE_MILLISECONDS - (Date.now() - started)));

    return page.evaluate(() => (window as unknown as { changes: number }).changes);
}

async function walk(browser: Browser, isPhone: boolean, taskId: string, errors: string[]): Promise<string[]> {
    const page = await ownerPage(browser, errors);
    if (isPhone) await page.setViewportSize(PHONE);
    await holdAnswers(page);
    const waiting: string[] = [];

    for (const click of [...PAGE_CLICKS, ...recordClicks(taskId, isPhone)]) {
        const changes = await changesAfter(page, isPhone, click);
        console.log(`${isPhone ? "phone" : "computer"}  ${click.name.padEnd(18)} ${changes > 0 ? "at once" : "WAITS"}`);
        if (changes === 0) waiting.push(`${click.name} (${isPhone ? "phone" : "computer"})`);
    }
    // The last click's answer is held too: wait for it, so the delete reaches the server.
    await page.waitForTimeout(HELD_MILLISECONDS * 2);
    await page.context().close();

    return waiting;
}

const taskId = required("THROWAWAY_TASK_ID");
const browser = await chromium.launch({ channel: process.env.WALK_BROWSER_CHANNEL });
const errors: string[] = [];
try {
    const waiting = [...(await walk(browser, true, taskId, errors)), ...(await walk(browser, false, taskId, errors))];
    assert.deepEqual(waiting, [], `These clicks show nothing within ${AT_ONCE_MILLISECONDS} ms: ${waiting.join(", ")}`);
    assertCleanConsole(errors);
} finally {
    await browser.close();
}
