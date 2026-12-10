/**
 * Walks usePanelVisit in three scenarios: the request log opens a request beside a filter field that keeps its value
 * while a superseded open stays hidden; a Subagents fold closed before it loads gives focus back and shows nothing late;
 * two opened tool calls each show the arguments they sent when their replies arrive reversed. Needs AGENTS_URL:
 * a chat page whose agent dispatched a subagent with children and at least two tool calls.
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... JOURNAL_BACKUP_CODE=... \
 *       AGENTS_URL=http://localhost:54700/chat/... node --experimental-strip-types tools/panel-visit-walk/walk.ts
 */
import assert from "node:assert/strict";
import { chromium, type Browser, type Page, type Route } from "playwright";
import { assertCleanConsole, base, ownerPage, required } from "../walk-session/session.ts";

const agentsUrl = required("AGENTS_URL");

/** Requests held at the network until the walk lets them go, in the order they came. */
class Held {
    readonly routes: Route[] = [];

    hold(route: Route): void {
        this.routes.push(route);
    }

    /** Lets one held request go on; a request the page already cancelled has nothing left to release. */
    async release(index: number): Promise<void> {
        await this.routes[index].continue().catch(() => undefined);
    }
}

async function until(condition: () => boolean, label: string): Promise<void> {
    for (let attempt = 0; attempt < 100; attempt++) {
        if (condition()) return;
        await new Promise((resolve) => setTimeout(resolve, 100));
    }

    assert.fail(`Waited too long for ${label}.`);
}

/** Holds every Inertia partial reload or visit whose selection names a prop that starts with the prefix. */
async function holdPartials(page: Page, prefix: string, held: Held, keys: string[]): Promise<void> {
    await page.route("**/*", async (route) => {
        const only = route.request().headers()["x-inertia-partial-data"] ?? "";
        const key = only.split(",").find((name) => name.startsWith(prefix));

        if (key === undefined) {
            await route.continue();

            return;
        }

        keys.push(key);
        held.hold(route);
    });
}

async function requestLogScenario(browser: Browser, errors: string[]): Promise<void> {
    const page = await ownerPage(browser, errors);
    await page.goto(`${base}/settings/request-log`);

    const search = page.getByLabel("Path or route");
    await search.fill("request-log");
    const entries = page.locator("[data-request-rows] tbody tr");
    await entries.nth(1).waitFor();

    const held = new Held();
    const keys: string[] = [];
    await page.route("**/settings/request-log/*", async (route) => {
        keys.push(route.request().url());
        held.hold(route);
    });

    const firstPath = (await entries.nth(0).locator("td").nth(2).innerText()).trim();
    const secondPath = (await entries.nth(1).locator("td").nth(2).innerText()).trim();
    await entries.nth(0).click();
    await until(() => held.routes.length >= 1, "the first request to open");
    await entries.nth(1).click();
    await until(() => held.routes.length >= 2, "the second request to open");

    await held.release(1);
    await page.locator("[data-request-detail]").waitFor();
    await held.release(0);
    await page.waitForTimeout(800);

    const detail = await page.locator("[data-request-detail] header b").innerText();
    assert.ok(detail.includes(secondPath), "The newest open owns the panel after the replies came reversed.");
    if (firstPath !== secondPath) {
        assert.ok(!detail.includes(firstPath), "The earlier request's late reply never shows.");
    }
    assert.equal(await search.inputValue(), "request-log", "The filter field keeps its value while the panel opens.");

    await page.unroute("**/settings/request-log/*");
    await page.context().close();
}

async function closedBeforeLoadScenario(browser: Browser, errors: string[]): Promise<void> {
    const page = await ownerPage(browser, errors);
    await page.goto(agentsUrl);
    await page.locator("[data-agents-at-work-button]").click();
    await page.locator("[data-agents-at-work]").waitFor();

    const children = page.locator("[data-agent-row]");
    const before = await children.count();
    const expander = page.getByRole("button", { name: /^Children of / }).first();
    const label = await expander.getAttribute("aria-label");
    assert.ok(label, "A subagent with children is listed.");

    const held = new Held();
    const keys: string[] = [];
    await holdPartials(page, "agentBranch_", held, keys);
    await expander.click();
    await until(() => held.routes.length >= 1, "the fold to ask for its children");

    await page.evaluate(() => (document.activeElement as HTMLElement | null)?.blur());
    await expander.dispatchEvent("click");
    const focusedLabel = await page.evaluate(() => document.activeElement?.getAttribute("aria-label") ?? "");
    assert.equal(focusedLabel, label, "Focus returns to the control that opened the fold.");

    await held.release(0);
    await page.waitForTimeout(800);
    assert.equal(await children.count(), before, "The late children stay hidden after the fold closed.");
    assert.equal(await expander.getAttribute("aria-expanded"), "false", "The fold stays closed.");

    await page.unroute("**/*");
    await page.context().close();
}

async function reversedToolCallsScenario(browser: Browser, errors: string[]): Promise<void> {
    const page = await ownerPage(browser, errors);
    await page.goto(agentsUrl);
    await page.locator("[data-agents-at-work-button]").click();
    await page.locator("[data-agent-row] button").filter({ hasText: /\S/ }).last().click();
    await page.getByRole("tab", { name: "Activity" }).click();

    const lines = page.locator("[data-tool-call]");
    await lines.nth(1).waitFor();

    const bodies = new Map<string, string>();
    page.on("response", async (response) => {
        const only = response.request().headers()["x-inertia-partial-data"] ?? "";
        const key = only.split(",").find((name) => name.startsWith("agentToolCall_"));

        if (key !== undefined) bodies.set(key, await response.text());
    });
    const held = new Held();
    const keys: string[] = [];
    await holdPartials(page, "agentToolCall_", held, keys);

    await lines.nth(0).locator("button").first().click();
    await lines.nth(1).locator("button").first().click();
    await until(() => held.routes.length >= 2, "both calls to ask for their detail");
    assert.notEqual(keys[0], keys[1], "Each call reads under a key of its call.");

    await held.release(1);
    await lines.nth(1).getByText("Arguments").first().waitFor();
    await held.release(0);
    await lines.nth(0).getByText("Arguments").first().waitFor();
    await page.waitForTimeout(500);

    const shown = [
        (await lines.nth(0).locator("[data-tool-call-detail]").innerText()).replace(/\s+/g, ""),
        (await lines.nth(1).locator("[data-tool-call-detail]").innerText()).replace(/\s+/g, ""),
    ];
    const sent = keys.map((key) => {
        const body = JSON.parse(bodies.get(key) ?? "{}") as { props?: Record<string, { arguments?: string }> };

        return (body.props?.[key]?.arguments ?? "").replace(/\s+/g, "").slice(0, 40);
    });
    assert.ok(shown[0].includes(sent[0]), "The first call shows the arguments it sent.");
    assert.ok(shown[1].includes(sent[1]), "The second call shows the arguments it sent.");

    await page.unroute("**/*");
    await page.context().close();
}

const browser = await chromium.launch();
const errors: string[] = [];

try {
    await requestLogScenario(browser, errors);
    await closedBeforeLoadScenario(browser, errors);
    await reversedToolCallsScenario(browser, errors);
} finally {
    await browser.close();
}

assertCleanConsole(errors);
console.log("Panel visit walk passed.");
