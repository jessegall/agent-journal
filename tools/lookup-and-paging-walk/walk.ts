/**
 * Walks four reads the page asks for again: the document and report panels opened from another page, the numbered
 * pager in both directions, the focus that returns to a followed task link after Back, and an agent moved between two
 * projects while their viewers and a bystander look on.
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... \
 *       DOCUMENT_OPENER_URL=... DOCUMENT_OPENER_TEXT="Open the document" DOCUMENT_TITLE="Title of that document" \
 *       REPORT_OPENER_URL=... REPORT_OPENER_TEXT="Open the report" REPORT_TITLE="Title of that report" \
 *       PAGED_LIST_URL="http://localhost:54700/tasks?status=open" TASK_DEPENDENCIES_URL=... \
 *       PROJECT_A_URL=... PROJECT_B_URL=... MOVED_AGENT="Agent name" MOVE_COMMAND="..." BYSTANDER_URL=... \
 *       SECOND_EMAIL=bob@example.test SECOND_PASSWORD=... node --experimental-strip-types tools/lookup-and-paging-walk/walk.ts
 *   The opener pages are not the document page or the report page. MOVE_COMMAND moves the agent from A to B.
 */
import assert from "node:assert/strict";
import { execSync } from "node:child_process";
import { type Browser, chromium, type Locator, type Page, type Route } from "playwright";
import {
    assertCleanConsole,
    ownerPage,
    partialResponseFor,
    required,
    signedInPage,
} from "../walk-session/session.ts";

const SLOW_WAIT_MILLISECONDS = 20_000;

/** A panel the walk opens: where its opener lives, what to click, its address, its title and its marker. */
type PanelCase = {
    name: string;
    openerUrl: string;
    openerText: string;
    title: string;
    address: RegExp;
    marker: string;
    recordPagePrefix: string;
};

const panelCases: PanelCase[] = [
    {
        name: "Document panel",
        openerUrl: required("DOCUMENT_OPENER_URL"),
        openerText: required("DOCUMENT_OPENER_TEXT"),
        title: required("DOCUMENT_TITLE"),
        address: /\/documents\/[^/]+\/panel$/,
        marker: "[data-document-panel]",
        recordPagePrefix: "/documents",
    },
    {
        name: "Report panel",
        openerUrl: required("REPORT_OPENER_URL"),
        openerText: required("REPORT_OPENER_TEXT"),
        title: required("REPORT_TITLE"),
        address: /\/reports\/[^/]+\/panel$/,
        marker: "[data-report-panel]",
        recordPagePrefix: "/reports",
    },
];

const pagedListUrl = required("PAGED_LIST_URL");
const dependenciesUrl = required("TASK_DEPENDENCIES_URL");
const projectA = required("PROJECT_A_URL");
const projectB = required("PROJECT_B_URL");
const movedAgent = required("MOVED_AGENT");
const moveCommand = required("MOVE_COMMAND");
const bystanderUrl = required("BYSTANDER_URL");
const secondEmail = required("SECOND_EMAIL");
const secondPassword = required("SECOND_PASSWORD");

async function walkPanelResolver(browser: Browser, errors: string[], panel: PanelCase): Promise<void> {
    const page = await ownerPage(browser, errors);
    await page.goto(panel.openerUrl);
    assert.ok(!new URL(page.url()).pathname.startsWith(panel.recordPagePrefix), `${panel.name}: opened from another page.`);

    const loaded = page.waitForResponse((response) => panel.address.test(new URL(response.url()).pathname));
    await page.getByText(panel.openerText, { exact: true }).first().click();
    const response = await loaded;
    assert.match(response.headers()["cache-control"] ?? "", /no-store/, `${panel.name}: the lookup is never stored.`);
    await page.locator(panel.marker).getByText(panel.title).first().waitFor({ state: "visible" });
    await page.context().close();

    const closing = await ownerPage(browser, errors);
    const held: { route?: Route } = {};
    await closing.route(panel.address, async (route) => {
        held.route = route;
    });
    await closing.goto(panel.openerUrl);
    await closing.getByText(panel.openerText, { exact: true }).first().click();
    await until(() => held.route !== undefined, `${panel.name}: the lookup is on its way and held.`);
    await closing.getByRole("button", { name: /^Close (Document|Report)$/ }).click();
    await held.route?.continue();
    await closing.waitForTimeout(2_000);
    assert.equal(await closing.getByText(panel.title).count(), 0, `${panel.name}: closed before it loaded shows no late content.`);
    assert.equal(await closing.locator(panel.marker).count(), 0, `${panel.name}: the closed panel stays gone.`);
    await closing.context().close();
}

async function until(isDone: () => boolean, message: string): Promise<void> {
    const deadline = Date.now() + SLOW_WAIT_MILLISECONDS;
    while (!isDone()) {
        assert.ok(Date.now() < deadline, message);
        await new Promise((resolve) => setTimeout(resolve, 100));
    }
}

/** What a results property holds that the page must draw: its items and its total. */
type ResultsShape = { items: number; total: number };

function resultsOf(body: unknown): ResultsShape {
    assert.ok(typeof body === "object" && body !== null && "props" in body, "The reply is an Inertia page.");
    const props: unknown = body.props;
    assert.ok(typeof props === "object" && props !== null, "The reply holds props.");
    assert.deepEqual(Object.keys(props), ["results"], "Only the results property came back.");
    assert.ok("results" in props);
    const results = props.results;
    assert.ok(typeof results === "object" && results !== null && "items" in results && "total" in results);
    assert.ok(Array.isArray(results.items) && typeof results.total === "number");

    return { items: results.items.length, total: results.total };
}

async function shownItems(page: Page): Promise<number> {
    return page.locator("[data-list-page-items] > li").count();
}

async function shownTotal(page: Page): Promise<number> {
    return Number(await page.locator("header span.tabular-nums").first().innerText());
}

async function pagePosition(page: Page): Promise<{ page: number; last: number }> {
    const text = await page.locator("[data-list-pager-position]").first().innerText();
    const match = /Page (\d+) of (\d+)/.exec(text);
    assert.ok(match, "The pager names its position.");

    return { page: Number(match[1]), last: Number(match[2]) };
}

async function stepPager(page: Page, direction: "Next" | "Previous", expectedPage: number, filters: URLSearchParams): Promise<void> {
    const headerBefore = await page.locator("header").first().innerText();
    const searchBefore = await page.locator("[data-list-search]").count();
    const replied = partialResponseFor(page, "results");
    await page.getByRole("navigation", { name: "Pages" }).first().getByRole("link", { name: direction }).click();
    const response = await replied;

    assert.equal(response.request().headers()["x-inertia-partial-data"], "results", `${direction}: only results was requested.`);
    const { items, total } = resultsOf(await response.json());
    await page.locator("[data-list-pager-position]").getByText(`Page ${expectedPage} of`).first().waitFor({ state: "visible" });
    assert.equal(await shownItems(page), items, `${direction}: the shown items are the ones that came back.`);
    assert.equal(await shownTotal(page), total, `${direction}: the count is the total that came back.`);
    assert.equal(await page.locator("header").first().innerText(), headerBefore, `${direction}: the header and its actions stay.`);
    assert.equal(await page.locator("[data-list-search]").count(), searchBefore, `${direction}: the search field stays.`);
    const query = new URL(page.url()).searchParams;
    for (const [name, value] of filters) {
        assert.equal(query.get(name), value, `${direction}: the filter ${name} stays in the address.`);
    }
}

async function walkPager(browser: Browser, errors: string[]): Promise<void> {
    const page = await ownerPage(browser, errors);
    await page.goto(pagedListUrl);
    const start = await pagePosition(page);
    assert.ok(start.last > start.page, "The list has a next page to walk to.");
    const filters = new URL(pagedListUrl).searchParams;
    filters.delete("page");
    assert.ok([...filters].length > 0, "PAGED_LIST_URL carries a filter in its address.");

    await stepPager(page, "Next", start.page + 1, filters);
    await stepPager(page, "Previous", start.page, filters);
    await page.context().close();
}

async function focusedTaskNumber(page: Page): Promise<string | null> {
    return page.evaluate(() => document.activeElement?.getAttribute("data-task-number") ?? null);
}

async function walkFocusAfterBack(browser: Browser, errors: string[]): Promise<void> {
    const page = await ownerPage(browser, errors);
    await page.goto(dependenciesUrl);
    const link: Locator = page.locator("a[data-task-number]").first();
    await link.waitFor({ state: "visible" });
    const number = await link.getAttribute("data-task-number");
    assert.ok(number, "The followed link names its task.");
    assert.equal(await focusedTaskNumber(page), null, "Before any visit no dependency link has focus.");

    await link.click();
    await page.waitForURL((url) => url.href !== dependenciesUrl);
    await page.goBack();
    await page.waitForFunction(
        (wanted) => document.activeElement?.getAttribute("data-task-number") === wanted,
        number,
    );

    await page.evaluate(() => (document.activeElement as HTMLElement).blur());
    await page.goForward();
    await page.waitForURL((url) => url.href !== dependenciesUrl);
    await page.goBack();
    await page.locator("a[data-task-number]").first().waitFor({ state: "visible" });
    await page.waitForTimeout(1_000);
    assert.equal(await focusedTaskNumber(page), null, "The focus returned once: a second Back takes none.");

    await page.goto(dependenciesUrl);
    await page.locator("a[data-task-number]").first().waitFor({ state: "visible" });
    await page.waitForTimeout(1_000);
    assert.equal(await focusedTaskNumber(page), null, "A new visit uses normal focus.");
    await page.context().close();
}

function agentSection(page: Page, title: string): Locator {
    return page
        .locator("section")
        .filter({ has: page.getByRole("heading", { name: title, exact: true, level: 3 }) })
        .last();
}

async function walkMembershipMove(browser: Browser, errors: string[]): Promise<void> {
    const viewerOfA = await ownerPage(browser, errors);
    const ownerOfB = await ownerPage(browser, errors);
    const viewerOfB = await signedInPage(browser, errors, secondEmail, secondPassword);
    const bystander = await ownerPage(browser, errors);

    await viewerOfA.goto(projectA);
    await ownerOfB.goto(projectB);
    await viewerOfB.goto(projectB);
    await bystander.goto(bystanderUrl);

    const inProject = (page: Page): Locator => agentSection(page, "Agents in this project").getByText(movedAgent).first();
    const inOthers = (page: Page): Locator => agentSection(page, "Other agents").getByText(movedAgent).first();
    await inProject(viewerOfA).waitFor({ state: "visible" });
    await inOthers(ownerOfB).waitFor({ state: "visible" });
    await inOthers(viewerOfB).waitFor({ state: "visible" });
    for (const page of [viewerOfA, ownerOfB, viewerOfB, bystander]) {
        await page.waitForLoadState("networkidle");
    }

    const bystanderVisits: string[] = [];
    bystander.on("request", (request) => {
        if (request.headers()["x-inertia"] === "true") bystanderVisits.push(request.url());
    });
    execSync(moveCommand, { stdio: "inherit" });

    await inOthers(viewerOfA).waitFor({ state: "visible", timeout: SLOW_WAIT_MILLISECONDS });
    assert.equal(await inProject(viewerOfA).count(), 0, "The viewer of A no longer lists the agent as working there.");
    await inProject(ownerOfB).waitFor({ state: "visible", timeout: SLOW_WAIT_MILLISECONDS });
    await inProject(viewerOfB).waitFor({ state: "visible", timeout: SLOW_WAIT_MILLISECONDS });
    assert.equal(await inOthers(viewerOfB).count(), 0, "The second user of B no longer lists the agent among the others.");

    await bystander.waitForTimeout(3_000);
    assert.deepEqual(bystanderVisits, [], "A page that shows neither project makes no reload.");
    for (const page of [viewerOfA, ownerOfB, viewerOfB, bystander]) {
        await page.context().close();
    }
}

async function walk(): Promise<void> {
    const browser = await chromium.launch();
    const errors: string[] = [];

    try {
        for (const panel of panelCases) {
            await walkPanelResolver(browser, errors, panel);
        }
        await walkPager(browser, errors);
        await walkFocusAfterBack(browser, errors);
        await walkMembershipMove(browser, errors);
    } finally {
        await browser.close();
    }

    assertCleanConsole(errors);
    console.log("Lookup and paging walk passed.");
}

await walk();
