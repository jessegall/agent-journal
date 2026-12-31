import assert from "node:assert/strict";
import type { Page } from "playwright";
import { measuredFaults, watchMoves } from "./measure.ts";

const WIDTHS = [1440, 390];
const FEWEST_PAGES = 20;
const ALIKE_PAGES = 2;
const LATEST_PART = 400;

/** A page with others of its kind, such as one entry of a log, by what it has in common with them; the page itself else. */
function kindOf(path: string): string {
    const [, , section, record, ...rest] = path.split("/");

    return record === undefined || section === "domains" ? path : [section, "*", ...rest].join("/");
}

/** Lets each file of the frontend arrive at another moment, so a part that comes late shows whether it moves the others. */
async function scatterParts(page: Page): Promise<void> {
    await page.route("**/build/assets/*.js", async (route) => {
        const late = [...route.request().url()].reduce((sum, sign) => sum + sign.charCodeAt(0), 0) % LATEST_PART;

        await new Promise((resolve) => setTimeout(resolve, late));
        await route.continue().catch(() => undefined);
    });
}

/** The settings pages this one leads to: its links, and the page behind the first item of its table while no panel covers it. */
async function pathsFrom(page: Page): Promise<string[]> {
    const links = await page
        .locator("[data-settings-page] a[href]")
        .evaluateAll((found) => found.map((link) => new URL((link as HTMLAnchorElement).href)));
    const paths = links.filter(({ origin }) => origin === new URL(page.url()).origin).map(({ pathname }) => pathname);
    const items = page.locator("[data-settings-scroll] [data-data-table-row][tabindex]");
    const hasPanel = await page.locator("[data-page-panel]").first().isVisible();

    if (!hasPanel && (await items.count()) > 0 && (await items.first().isVisible())) {
        const before = page.url();

        await items.first().click();
        await page.waitForURL((url) => url.href !== before, { timeout: 5000 }).catch(() => undefined);
        paths.push(new URL(page.url()).pathname);
    }

    return paths.filter((path) => path === "/settings" || path.startsWith("/settings/"));
}

/** Opens the page and waits until all of it is there. */
async function open(page: Page, base: string, path: string): Promise<void> {
    const answer = await page.goto(base + path);

    assert.ok(answer?.ok(), `${path} opens: ${answer?.status()}.`);
    await page.locator("[data-settings-scroll], [data-settings-sidebar]").first().waitFor({ state: "attached" });
    await page.waitForFunction(
        () => !document.querySelector("[data-settings-loading], [data-settings-page] [aria-busy=true]"),
    );
    await page.evaluate(() => document.fonts.ready);

    // On a phone the menu stands in the place of the first page until it is pressed there.
    const chosen = page.locator("[data-settings-sidebar] a[aria-current]").first();

    if (path === "/settings" && !(await page.locator("[data-settings-scroll]").isVisible())) await chosen.click();
}

/** What is wrong with each settings page at this width, by its address. */
async function walkAt(page: Page, base: string, width: number): Promise<Map<string, string[]>> {
    await page.setViewportSize({ width, height: 900 });

    const found = new Map<string, string[]>();
    const kinds = new Map<string, number>();
    const waiting = ["/settings"];

    for (let path = waiting.shift(); path !== undefined; path = waiting.shift()) {
        const seen = kinds.get(kindOf(path)) ?? 0;

        if (found.has(path) || seen >= ALIKE_PAGES) continue;

        kinds.set(kindOf(path), seen + 1);
        await open(page, base, path);

        const moves = await page.evaluate(
            () => (window as unknown as { movedOnSettingsPage: string[] }).movedOnSettingsPage,
        );
        const faults = [...(await page.evaluate(measuredFaults)), ...moves];

        found.set(
            path,
            faults.map((fault) => `${width}  ${path}  ${fault}`),
        );
        console.log([`${width}  ${path}  ${faults.length || "no"} faults`, ...faults].join("\n      "));
        waiting.push(...(await pathsFrom(page)));
    }

    return found;
}

/**
 * Measures every settings page the signed-in page can reach, at all widths at once, and gives back all that is crooked.
 */
export async function crookedPages(signedIn: Page, base: string): Promise<string[]> {
    const walks = WIDTHS.map(async (width) => {
        const page = await signedIn.context().newPage();

        await page.addInitScript(watchMoves);
        await scatterParts(page);

        const pages = await walkAt(page, base, width);

        await page.close();

        return pages;
    });

    const measured = await Promise.all(walks);

    for (const pages of measured) {
        assert.ok(pages.size >= FEWEST_PAGES, `The menu led to ${pages.size} pages, which is too few to be all.`);
    }

    return measured.flatMap((pages) => [...pages.values()].flat());
}
