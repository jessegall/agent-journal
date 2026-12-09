/**
 * Walks the bell in two tabs: one arrival raises both counts and only the lease holder toasts it; after that tab closes
 * the other takes the lease and stays silent about it. NOTIFY_COMMAND delivers one notification to the owner.
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... \
 *       NOTIFY_COMMAND="..." node --experimental-strip-types tools/notification-walk/walk.ts
 */
import assert from "node:assert/strict";
import { execSync } from "node:child_process";
import { type BrowserContext, chromium, type Page } from "playwright";

const LEASE_MILLISECONDS = 30_000;

const base = process.env.JOURNAL_URL ?? "http://localhost:54700";
const email = required("JOURNAL_EMAIL");
const password = required("JOURNAL_PASSWORD");
const notifyCommand = required("NOTIFY_COMMAND");

function required(name: string): string {
    const value = process.env[name];
    assert.ok(value, `Set ${name} before the walk.`);

    return value;
}

async function signIn(context: BrowserContext, errors: string[]): Promise<Page> {
    const page = await openTab(context, errors);
    await page.goto(`${base}/login`);
    await page.getByLabel("Email").fill(email);
    await page.getByLabel("Password").fill(password);
    await page.getByRole("button", { name: "Sign in" }).click();
    await page.waitForURL((url) => !url.pathname.startsWith("/login"));

    return page;
}

async function openTab(context: BrowserContext, errors: string[]): Promise<Page> {
    const page = await context.newPage();
    page.on("console", (message) => message.type() === "error" && errors.push(message.text()));
    page.on("pageerror", (error) => errors.push(error.message));

    return page;
}

/** The unread count the bell's button names, or null before it loaded. */
async function unreadOf(page: Page): Promise<number | null> {
    const label = await page
        .getByRole("button", { name: /^Notifications/ })
        .first()
        .getAttribute("aria-label");
    const match = label?.match(/(\d+) unread/);

    return match ? Number(match[1]) : null;
}

async function toastCount(page: Page): Promise<number> {
    return page.getByRole("status").filter({ hasText: /\S/ }).count();
}

const browser = await chromium.launch();
const errors: string[] = [];

try {
    const context = await browser.newContext({ viewport: { width: 1280, height: 800 } });
    const first = await signIn(context, errors);
    const second = await openTab(context, errors);
    await second.goto(`${base}/`);
    await first.bringToFront();
    await first.waitForTimeout(1_500);

    const before = (await unreadOf(first)) ?? 0;
    execSync(notifyCommand, { stdio: "inherit" });

    await first.waitForFunction(
        (count) =>
            /(\d+) unread/.exec(
                document.querySelector('[aria-label^="Notifications"]')?.getAttribute("aria-label") ?? "",
            )?.[1] === String(count),
        before + 1,
    );
    await second.waitForTimeout(2_000);
    assert.equal(await unreadOf(second), before + 1, "The second tab counts the arrival too.");
    assert.ok((await toastCount(first)) >= 1, "The lease holder announces the arrival.");
    assert.equal(await toastCount(second), 0, "A tab without the lease stays silent.");

    await first.close();
    await second.bringToFront();
    await second.waitForTimeout(LEASE_MILLISECONDS + 2_000);
    assert.equal(await toastCount(second), 0, "The arrival already announced stays silent after the hand-over.");

    assert.deepEqual(errors, [], "The console stays clean.");
    console.log("The notification walk passed.");
} finally {
    await browser.close();
}
