/**
 * Opens every settings page a journal has, at 1440 and 390 pixels wide, and measures its lines, edges and room. It finds
 * the pages itself, through the menu of the settings and every link on them, so a new page is measured too.
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... \
 *       node --experimental-strip-types tools/settings-page-walk/walk.ts
 */
import assert from "node:assert/strict";
import { chromium } from "playwright";
import { base, ownerPage } from "../walk-session/session.ts";
import { proveMeasure } from "./crooked.ts";
import { crookedPages } from "./pages.ts";

const browser = await chromium.launch();

try {
    await proveMeasure(browser);

    const faults = await crookedPages(await ownerPage(browser, []), base);

    assert.equal(faults.length, 0, `${faults.length} faults on the settings pages:\n${faults.join("\n")}`);
    console.log("Every settings page is straight.");
} finally {
    await browser.close();
}
