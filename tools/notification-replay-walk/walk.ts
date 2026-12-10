/**
 * Walks bell recovery with history page two merged and a later unseen receipt whose sequence and version lie above
 * 9007199254740993: the new head appears once, page two stays, the count is right and Mark all read posts `through`
 * as the exact decimal string. The seeded receipt counter must already be past RECEIPT_ABOVE (default 9007199254740993).
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... NOTIFY_COMMAND="..." \
 *       JOURNAL_BACKUP_CODE=... RECEIPT_ABOVE=9007199254740993 node --experimental-strip-types tools/notification-replay-walk/walk.ts
 */
import assert from "node:assert/strict";
import { execSync } from "node:child_process";
import { chromium, type Page } from "playwright";
import { assertCleanConsole, base, LiveSocket, ownerPage, partialResponseFor, required } from "../walk-session/session.ts";

const notifyCommand = required("NOTIFY_COMMAND");
const above = BigInt(process.env.RECEIPT_ABOVE ?? "9007199254740993");

/** The unread count the bell's button names, or null before it loaded. */
async function unreadOf(page: Page): Promise<number | null> {
    const label = await page.getByRole("button", { name: /^Notifications/ }).first().getAttribute("aria-label");
    const match = label?.match(/(\d+) unread/);

    return match ? Number(match[1]) : null;
}

/** The titles the open list shows, top to bottom. */
async function titlesOf(page: Page): Promise<string[]> {
    return page.locator("#notification-panel li p[title]").evaluateAll((lines) =>
        lines.map((line) => line.getAttribute("title") ?? ""),
    );
}

/** Waits until the bell names exactly this many unread receipts. */
async function waitForUnread(page: Page, count: number): Promise<void> {
    await page.waitForFunction(
        (wanted) =>
            /(\d+) unread/.exec(
                document.querySelector('[aria-label^="Notifications"]')?.getAttribute("aria-label") ?? "",
            )?.[1] === String(wanted),
        count,
    );
}

type Head = { title: string; through: string; version: string; sequence: string };

/** The newest receipt of a head answer, read from its raw text so a number above 2^53 is not rounded. */
function headOf(text: string): Head {
    const through = text.match(/"through":"(\d+)"/)?.[1];
    const version = text.match(/"version":"(\d+)"/)?.[1];
    const sequence = text.match(/"items":\[\{[^}]*?"sequence":(\d+)/)?.[1];
    assert.ok(through && version && sequence, "The head carries its through, version and newest sequence in full digits.");
    const parsed = JSON.parse(text) as { props: { notificationHead: { items: { title: string }[] } } };

    return { title: parsed.props.notificationHead.items[0].title, through, version, sequence };
}

const browser = await chromium.launch();
const errors: string[] = [];

try {
    const page = await ownerPage(browser, errors);
    const live = await LiveSocket.follow(page);
    await page.goto(`${base}/`);
    await page.getByRole("button", { name: /^Notifications/ }).first().click();
    await page.getByRole("heading", { name: "Notifications" }).waitFor();

    const nextPage = partialResponseFor(page, "notificationReceipts");
    await page.getByRole("button", { name: "Load older" }).click();
    await nextPage;
    const merged = await titlesOf(page);
    assert.ok(merged.length > 0, "History page two is merged into the list.");
    const before = (await unreadOf(page)) ?? 0;

    await live.lose();
    execSync(notifyCommand, { stdio: "inherit" });
    const headAnswer = partialResponseFor(page, "notificationHead");
    await live.restore();
    const head = headOf(await (await headAnswer).text());

    assert.ok(BigInt(head.version) > above, "The new receipt's version is above the largest safe number.");
    assert.ok(BigInt(head.sequence) > above, "The new receipt's sequence is above the largest safe number.");
    await waitForUnread(page, before + 1);
    assert.equal(await unreadOf(page), before + 1, "The count rises by the one new receipt.");

    const listed = await titlesOf(page);
    for (const title of merged) {
        assert.ok(listed.includes(title), `History page two keeps "${title}".`);
    }
    assert.equal(listed.filter((title) => title === head.title).length, 0, "The new head waits behind its button.");

    await page.getByRole("button", { name: "New notifications" }).click();
    await page.getByText(head.title, { exact: true }).first().waitFor();
    assert.equal((await titlesOf(page)).filter((title) => title === head.title).length, 1, "The new head shows once.");

    const marked = page.waitForRequest((request) => request.method() === "POST" && /through/.test(request.postData() ?? ""));
    await page.getByRole("button", { name: "Mark all read" }).click();
    const body = JSON.parse((await marked).postData() ?? "{}") as { through?: unknown };
    assert.equal(typeof body.through, "string", "Mark all sends through as a string.");
    assert.equal(body.through, head.through, "Mark all sends the exact decimal digits of the head's watermark.");
    assert.ok(BigInt(String(body.through)) > above, "The watermark sent is above the largest safe number.");
    await waitForUnread(page, 0);

    await page.context().close();
} finally {
    await browser.close();
}

assertCleanConsole(errors);
console.log("Notification replay walk passed.");
