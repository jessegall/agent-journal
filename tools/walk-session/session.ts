/**
 * What every browser walk shares: its settings from the environment, a fresh signed-in context per scenario that
 * records console and page errors, and a wait for one Inertia response by address and by prefetch.
 */
import assert from "node:assert/strict";
import { type Browser, type Page, type Response } from "playwright";

export const base = process.env.JOURNAL_URL ?? "http://localhost:54700";

/** The value of a setting the walk cannot run without. */
export function required(name: string): string {
    const value = process.env[name];
    assert.ok(value, `Set ${name} before the walk.`);

    return value;
}

/** A fresh browser context, signed in as the given user, that records every console error and page error. */
export async function signedInPage(browser: Browser, errors: string[], email: string, password: string): Promise<Page> {
    const context = await browser.newContext({ viewport: { width: 1280, height: 800 } });
    const page = await context.newPage();
    page.on("console", (message) => {
        if (message.type() === "error" && !message.text().includes("net::ERR_INTERNET_DISCONNECTED")) {
            errors.push(message.text());
        }
    });
    page.on("pageerror", (error) => errors.push(error.message));

    await page.goto(`${base}/login`);
    await page.getByLabel("Email").fill(email);
    await page.getByLabel("Password").fill(password);
    await page.getByRole("button", { name: "Sign in" }).click();
    const backupCode = process.env.JOURNAL_BACKUP_CODE;
    if (backupCode) {
        await page.getByLabel("Backup code").fill(backupCode);
        await page.getByRole("button", { name: "Sign in" }).click();
    }
    await page.waitForURL((url) => !url.pathname.startsWith("/login"));

    return page;
}

/** The owner's signed-in page, from JOURNAL_EMAIL and JOURNAL_PASSWORD. */
export async function ownerPage(browser: Browser, errors: string[]): Promise<Page> {
    return signedInPage(browser, errors, required("JOURNAL_EMAIL"), required("JOURNAL_PASSWORD"));
}

/** The next Inertia GET response at this address, a prefetch or a real visit as asked. */
export function responseAt(page: Page, url: string, prefetch: boolean): Promise<Response> {
    return page.waitForResponse((response) => {
        const request = response.request();
        const headers = request.headers();

        return response.url() === url && request.method() === "GET" && headers["x-inertia"] === "true"
            && (headers.purpose === "prefetch") === prefetch;
    });
}

/** The next Inertia GET response whose partial selection names this prop. */
export function partialResponseFor(page: Page, prop: string): Promise<Response> {
    return page.waitForResponse((response) => {
        const only = response.request().headers()["x-inertia-partial-data"] ?? "";

        return response.request().method() === "GET" && only.split(",").includes(prop);
    });
}

/** Fails the walk when any scenario left an error in the console. */
export function assertCleanConsole(errors: string[]): void {
    assert.deepEqual(errors, [], "The browser console stays clean.");
}
