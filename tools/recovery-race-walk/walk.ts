/**
 * Walks the protected view under races: two recovery visits in one generation, where only the latest one's reply shows
 * content and the earlier one's late reply never does, with a typed draft restored; and a full visit started before a
 * revoke, whose released reply shows nothing. REVOKE_COMMAND makes the server invalidate the owner's protected views.
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... TASK_A=12 TASK_B=13 \
 *       REVOKE_COMMAND="..." JOURNAL_BACKUP_CODE=... node --experimental-strip-types tools/recovery-race-walk/walk.ts
 */
import assert from "node:assert/strict";
import { execSync } from "node:child_process";
import { chromium, type Browser, type Page, type Route } from "playwright";
import { assertCleanConsole, base, LiveSocket, ownerPage, required } from "../walk-session/session.ts";

const RECOVERY_HEADER = "x-journal-recovery";

const taskA = required("TASK_A");
const taskB = required("TASK_B");
const revokeCommand = required("REVOKE_COMMAND");

const pageOfA = `${base}/tasks/${taskA}`;
const pageOfB = `${base}/tasks/${taskB}`;

async function until(condition: () => boolean, label: string): Promise<void> {
    for (let attempt = 0; attempt < 150; attempt++) {
        if (condition()) return;
        await new Promise((resolve) => setTimeout(resolve, 100));
    }

    assert.fail(`Waited too long for ${label}.`);
}

/** Lets a held request go on; one the page already cancelled has nothing left to release. */
async function release(route: Route): Promise<void> {
    await route.continue().catch(() => undefined);
}

async function showsContent(page: Page): Promise<boolean> {
    return page.locator("main").isVisible();
}

async function hidden(page: Page): Promise<void> {
    await page.waitForFunction(() => !document.querySelector("main")?.checkVisibility());
}

async function twoRecoveriesScenario(browser: Browser, errors: string[]): Promise<void> {
    const page = await ownerPage(browser, errors);
    const live = await LiveSocket.follow(page);
    await page.goto(pageOfA);
    await page.locator("main").waitFor({ state: "visible" });

    const draftField = page.locator("main textarea").first();
    const hasDraft = (await draftField.count()) > 0;
    if (hasDraft) {
        await draftField.fill("A draft typed before the connection broke");
    }

    const held: Route[] = [];
    await page.route("**/*", async (route) => {
        if (route.request().headers()[RECOVERY_HEADER] === undefined) {
            await route.continue();

            return;
        }

        held.push(route);
    });

    await live.lose();
    await hidden(page);
    await live.restore();
    await until(() => held.length >= 1, "the first recovery visit");
    assert.equal(await showsContent(page), false, "Content stays hidden while the first recovery waits.");

    await live.lose();
    await page.waitForTimeout(500);
    await live.restore();
    await until(() => held.length >= 2, "the second recovery visit");
    const first = held[0].request().headers()[RECOVERY_HEADER];
    const second = held[1].request().headers()[RECOVERY_HEADER];
    assert.notEqual(first, second, "The second recovery asks under a fresh recovery id.");

    await release(held[0]);
    await page.waitForTimeout(1_000);
    assert.equal(await showsContent(page), false, "The earlier recovery's late reply never shows content.");

    await release(held[1]);
    await page.locator("main").waitFor({ state: "visible" });
    assert.ok(await showsContent(page), "The latest recovery's reply shows the content.");

    if (hasDraft) {
        assert.equal(
            await draftField.inputValue(),
            "A draft typed before the connection broke",
            "The matching recovery restores the eligible draft.",
        );
    }

    await page.unroute("**/*");
    await page.context().close();
}

/** Waits until the page shows the task's own detail, whose heading line is "Task <number>". */
async function detailShown(page: Page, task: string): Promise<void> {
    await page.waitForFunction(
        (heading) => (document.querySelector("main") as HTMLElement | null)?.innerText.split("\n").some((line) => line.trim() === heading),
        `Task ${task}`,
    );
}

function linesOf(text: string): string[] {
    return text.split("\n").map((line) => line.trim()).filter((line) => line !== "");
}

async function purgedVisitScenario(browser: Browser, errors: string[]): Promise<void> {
    const page = await ownerPage(browser, errors);
    await page.goto(pageOfB);
    await detailShown(page, taskB);
    const textOfB = await page.locator("main").innerText();
    await page.goto(pageOfA);
    await detailShown(page, taskA);
    const linesOfA = new Set(linesOf(await page.locator("main").innerText()));
    const onlyInB = linesOf(textOfB).filter((line) => !linesOfA.has(line));
    assert.ok(onlyInB.length > 0, "Task B shows something task A does not.");

    const held: Route[] = [];
    await page.route(pageOfB, async (route) => {
        const headers = route.request().headers();

        if (headers["x-inertia"] !== "true" || headers.purpose === "prefetch") {
            await route.continue();

            return;
        }

        held.push(route);
    });

    await page.locator(`a[href="${pageOfB}"], a[href="/tasks/${taskB}"]`).first().click();
    await until(() => held.length >= 1, "the full visit to task B");

    const recovered = page.waitForRequest((request) => request.headers()[RECOVERY_HEADER] !== undefined);
    execSync(revokeCommand, { stdio: "inherit" });
    await recovered;
    await release(held[0]);
    await page.waitForTimeout(1_000);

    const pathOfA = new URL(pageOfA).pathname;
    assert.equal(new URL(page.url()).pathname, pathOfA, "The older visit does not move the page.");
    await detailShown(page, taskA);
    const shown = new Set(linesOf(await page.locator("main").innerText()));
    for (const line of onlyInB) {
        assert.ok(!shown.has(line), `Nothing of the older visit shows: "${line}".`);
    }

    await page.unroute(pageOfB);
    await page.context().close();
}

const browser = await chromium.launch();
const errors: string[] = [];

try {
    await twoRecoveriesScenario(browser, errors);
    await purgedVisitScenario(browser, errors);
} finally {
    await browser.close();
}

assertCleanConsole(errors);
console.log("Recovery race walk passed.");
