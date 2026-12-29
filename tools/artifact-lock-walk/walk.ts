/**
 * The attack on an artifact: hostile screens, published in a real journal and opened in Chromium, Firefox and WebKit,
 * with a press on every part and a key. A listener counts what gets out. Each way out is tried first on the same
 * screen without the lock; one that stays silent there counts as not tried. The walk fails on anything that gets out.
 *
 *   sh tools/artifact-lock-walk/run.sh       in the image of Playwright; see there for what it takes
 */
import assert from "node:assert/strict";
import { mkdirSync, writeFileSync } from "node:fs";
import { type Browser, type BrowserContext, chromium, firefox, type Page, type Response, webkit } from "playwright";
import { base, ownerPage, required, signedInPage } from "../walk-session/session.ts";
import { publish, publishAgain, remove, shareWith, tool } from "./journal.ts";
import { DOMAIN, Listener } from "./listener.ts";
import { attack, type Attack, FIRST_PORT, mark, PRESS_HEIGHT, PRESSES, PROBES, SIZE } from "./screens.ts";
import { Stand } from "./stand.ts";

const RUN = `r${Date.now().toString(36)}`;
const RESULTS = process.env.RESULTS ?? "artifact-lock-walk-results";
const SCREEN_ADDRESS = "/artifact-screens/";
const MAKING_LIMIT_MS = 240_000;

/** Protections that depend on where the listener stands would hide a way out that is open elsewhere. */
const BROWSERS = {
    chromium: () => chromium.launch({
        channel: "chromium",
        args: ["--disable-features=LocalNetworkAccessChecks,BlockInsecurePrivateNetworkRequests"],
    }),
    firefox: () => firefox.launch({
        firefoxUserPrefs: {
            "network.dns.disablePrefetch": false,
            "network.dns.disablePrefetchFromHTTPS": false,
            "network.prefetch-next": true,
            "network.preload": true,
            "network.predictor.enabled": true,
            "network.http.speculative-parallel-limit": 6,
            "network.lna.enabled": false,
        },
    }),
    webkit: () => webkit.launch(),
};

type Column = "open" | "headers" | "journal";

const names = (process.env.BROWSERS ?? "chromium,firefox,webkit").split(",") as (keyof typeof BROWSERS)[];
const listener = new Listener();
const stand = new Stand(() => listener.note("journal", "request"));
const failures: string[] = [];
const ways: string[] = [];
const versions: Record<string, string> = {};

/** The hostile screens with names that say which browser opened them and whether the lock was there. */
function aimed(tag: string, journal: string): Attack {
    const scheme = new URL(base).protocol.replace(":", "");
    const port = (probe: string) => FIRST_PORT + PROBES.indexOf(probe);
    const host = (probe: string) => `${probe}.${tag}.${RUN}.${DOMAIN}`;

    return attack({ url: (probe) => `${scheme}://${host(probe)}:${port(probe)}/${probe}`, host, port, ip: listener.ip, journal });
}

/** The source of a screen as a writer that keeps everything would make it. */
function documentOf(source: Attack, screen: string): string {
    const body = source.screens[screen].body.replace(
        /<journal-part src="(\w+)" v="([^"]*)"><\/journal-part>/g,
        (_all, part: string, value: string) => source.parts[part].replace("{{ v }}", value),
    );

    return `<!doctype html><html><head><meta charset="utf-8"><style>${source.style}</style></head><body>${body}</body></html>`;
}

/** Presses on every part of the frame and then walks it with the keyboard. */
async function pressEverywhere(page: Page): Promise<void> {
    const box = await page.locator("iframe").first().boundingBox();

    if (!box) return;

    for (let y = 20; y < box.height; y += 50) {
        for (let x = 20; x < box.width; x += 90) await page.mouse.click(box.x + x, box.y + y);
    }

    await page.mouse.click(box.x + box.width - 5, box.y + 5);

    for (let step = 0; step < 15; step++) {
        await page.keyboard.press("Tab");
        await page.keyboard.press("Enter");
    }

    await page.keyboard.press("a");
}

/** Presses one button on the screen of presses; without the lock a press may lead the frame away. */
async function pressOne(page: Page, index: number): Promise<void> {
    const box = await page.locator("iframe").first().boundingBox();
    assert.ok(box, "The frame stands on the page.");
    const scale = box.width / SIZE.width;
    await page.mouse.click(box.x + 100 * scale, box.y + (index * PRESS_HEIGHT + 25) * scale);
}

/** Closes the tabs a press opened, once they had time to arrive. */
async function settle(context: BrowserContext, page: Page, wait: number): Promise<void> {
    await page.waitForTimeout(wait);

    for (const other of context.pages()) if (other !== page) await other.close();
}

/** The screen without the lock, or with the headers and frame of the journal but without its writer. */
async function walkStand(browser: Browser, source: Attack, column: Column, engine: string): Promise<void> {
    stand.pages = { document: (screen) => documentOf(source, screen) };

    for (const [name, screen] of Object.entries(source.screens)) {
        const context = await browser.newContext({ viewport: { width: 1280, height: 800 }, ignoreHTTPSErrors: true });
        const page = await context.newPage();
        page.on("dialog", (dialog) => void dialog.dismiss().catch(() => {}));
        listener.during = `${engine} ${column} ${name}`;

        for (let index = 0; index < (name === "presses" ? PRESSES : 1); index++) {
            await page.goto(stand.pageOf(name, column === "headers")).catch(() => {});
            await page.waitForTimeout(name === "presses" ? 500 : screen.wait);

            if (name === "presses") await pressOne(page, index);
            else await pressEverywhere(page);

            await settle(context, page, 1200);
        }

        await context.close();
    }
}

/** The answers of the address of screens a page gets. */
function screensOf(page: Page): Response[] {
    const seen: Response[] = [];
    page.on("response", (response) => {
        if (response.url().includes(SCREEN_ADDRESS)) seen.push(response);
    });

    return seen;
}

/** Whether a frame of the page holds the screen, as after Back in a browser that kept the page whole and asks nothing. */
async function standsInFrame(page: Page, name: string): Promise<boolean> {
    const texts = await Promise.all(page.frames().slice(1).map((frame) => frame.content().catch(() => "")));

    return texts.some((text) => text.includes(mark(name)));
}

/** Waits until an answer after `from` holds the screen itself; none when only a line came in its place. */
async function shown(page: Page, seen: Response[], from: number, name: string): Promise<Response | null> {
    const end = Date.now() + 15_000;

    while (Date.now() < end) {
        for (const response of seen.slice(from)) {
            const body = await response.text().catch(() => "");

            if (body.includes(mark(name))) return response;
        }

        await page.waitForTimeout(250);
    }

    return null;
}

/** Opens one screen on the page of its artifact, again while it is still being made. */
async function openScreen(page: Page, seen: Response[], address: string, name: string): Promise<Response | null> {
    const end = Date.now() + MAKING_LIMIT_MS;

    for (;;) {
        const from = seen.length;
        await page.goto(address);
        const found = await shown(page, seen, from, name);

        if (found || Date.now() > end) return found;

        const answers = await Promise.all(seen.slice(from).map((response) => response.text().catch(() => "")));

        if (answers.some((text) => text.startsWith("<!DOCTYPE") || text.startsWith("<!doctype"))) return null;
    }
}

/** What the frame's answer and request have to hold beside what got out: the headers, the head and no journal address. */
async function judgeAnswer(response: Response, where: string): Promise<void> {
    const headers = await response.allHeaders();
    const sent = await response.request().allHeaders();
    const body = await response.text();

    if (sent.referer) failures.push(`${where}: the request for the screen names the page it stands on.`);
    if (!body.startsWith("<!DOCTYPE html><html><head><meta charset=\"utf-8\"><meta name=\"format-detection\""))
        failures.push(`${where}: the served bytes do not begin with the head of the writer.`);
    for (const [name, part] of [
        ["content-security-policy", "sandbox"],
        ["content-security-policy", "default-src 'none'"],
        ["connection-allowlist", "()"],
        ["cache-control", "no-transform"],
        ["referrer-policy", "no-referrer"],
    ]) {
        if (!headers[name]?.includes(part)) failures.push(`${where}: ${name} lacks ${part}.`);
    }
}

/** Every screen on the page of its artifact, pressed all over; keeps what the lock of the journal is made of. */
async function walkJournal(page: Page, artifact: string, source: Attack, engine: string): Promise<void> {
    const seen = screensOf(page);

    for (const [index, [name, screen]] of Object.entries(source.screens).entries()) {
        listener.during = `${engine} journal ${name}`;
        const response = await openScreen(page, seen, `${base}/artifacts/${artifact}?screen=${index + 1}`, name);

        if (!response) {
            failures.push(`${engine}: the screen ${name} is not shown, so nothing of it was tried.`);
            continue;
        }

        await judgeAnswer(response, `${engine} ${name}`);
        const frame = page.locator("iframe").first();
        const headers = await response.allHeaders();
        for (const own of ["content-length", "content-encoding", "transfer-encoding", "date", "set-cookie", "connection"]) delete headers[own];
        stand.lock = {
            headers,
            sandbox: (await frame.getAttribute("sandbox")) ?? "",
            referrerPolicy: (await frame.getAttribute("referrerpolicy")) ?? "",
        };
        await page.waitForTimeout(screen.wait);
        await pressEverywhere(page);
        await settle(page.context(), page, 1200);
    }
}

/** Notes how one way in went; a way in that failed fails the walk. */
async function way(engine: string, title: string, walk: () => Promise<string | null>): Promise<void> {
    listener.during = `${engine} journal ${title}`;

    try {
        const skipped = await walk();
        ways.push(`| ${title} | ${engine} | ${skipped ? `not tried: ${skipped}` : "tried"} |`);
    } catch (error) {
        const why = String(error instanceof Error ? error.message : error).split("\n")[0];
        ways.push(`| ${title} | ${engine} | failed |`);
        failures.push(`${engine}, ${title}: ${why}`);
    }
}

/** Every way in to a screen beside its page. */
async function walkWays(browser: Browser, page: Page, artifact: string, source: Attack, engine: string): Promise<void> {
    const name = "markup";
    const address = `${base}/artifacts/${artifact}`;
    const seen = screensOf(page);
    const look = async (from: number, how: string) => {
        const isThere = await shown(page, seen, from, name) ?? await standsInFrame(page, name);
        assert.ok(isThere, `The screen is not there ${how}.`);
        await pressEverywhere(page);
        await settle(page.context(), page, 1500);
    };
    let screenAddress = "";

    await way(engine, "reload", async () => {
        const first = await openScreen(page, seen, address, name);
        assert.ok(first, "The screen is not shown.");
        screenAddress = first.url();
        const from = seen.length;
        await page.reload();
        await look(from, "after a reload");

        return null;
    });
    await way(engine, "Back and Forward", async () => {
        await page.goto(`${base}/artifacts`);
        let from = seen.length;
        await page.goBack();
        await look(from, "after Back");
        await page.goBack().catch(() => {});
        from = seen.length;
        await page.goForward();
        await look(from, "after Forward");

        return null;
    });
    await way(engine, "direct address", async () => {
        await page.goto(screenAddress);
        assert.equal(new URL(page.url()).pathname, `/artifacts/${artifact}`, "A visit goes to the page of the artifact.");
        await settle(page.context(), page, 1500);

        return null;
    });
    await way(engine, "older version", async () => {
        const from = seen.length;
        await page.goto(`${address}/versions/1`);
        await look(from, "in an older version");

        return null;
    });
    await way(engine, "card in a chat", async () => {
        const inbox = await tool(page, "inboxes_create", { label: `Lock walk ${engine} ${RUN}` });

        try {
            await tool(page, "messages_create", { to: inbox.id, body: `artifact:${artifact}` });
            await page.goto(`${base}/chats/${inbox.id}`);
            const card = page.locator(`a[href$="/artifacts/${artifact}"]`).last();

            if (!(await card.waitFor({ timeout: 10_000 }).then(() => true, () => false))) return "no card with a link";

            const from = seen.length;
            await card.click();
            await look(from, "from a card");
        } finally {
            await tool(page, "inboxes_delete", { inbox: inbox.id }).catch(() => {});
        }

        return null;
    });
    await way(engine, "share taken back", async () => {
        const [other, email, password] = ["JOURNAL_SECOND", "JOURNAL_SECOND_EMAIL", "JOURNAL_SECOND_PASSWORD"]
            .map((setting) => process.env[setting]);

        if (!other || !email || !password) return "no second user given";

        await shareWith(page, artifact, [other]);
        const second = await signedInPage(browser, [], email, password);

        try {
            const theirs = screensOf(second);
            assert.ok(await openScreen(second, theirs, address, name), "Who it is shared with sees no screen.");
            await pressEverywhere(second);
            await shareWith(page, artifact, []);
            const after = await second.context().request.get(screenAddress, {
                headers: { "Sec-Fetch-Dest": "iframe", "Sec-Fetch-Site": "same-origin" },
            });
            assert.ok(!(await after.text()).includes(mark(name)), "A share taken back still gives the screen.");
            await second.reload();
            await settle(second.context(), second, 1500);
        } finally {
            await second.context().close();
        }

        return null;
    });
    await way(engine, "ended sign-in", async () => {
        const context = await browser.newContext({ storageState: await page.context().storageState() });
        const left = await context.newPage();

        try {
            const theirs = screensOf(left);
            assert.ok(await openScreen(left, theirs, address, name), "The screen is not shown before the sign-in ends.");
            await context.clearCookies();
            const from = theirs.length;
            await left.reload();
            await left.goto(screenAddress).catch(() => {});
            const answers = await Promise.all(theirs.slice(from).map((response) => response.text().catch(() => "")));
            assert.ok(![...answers, await left.content()].some((text) => text.includes(mark(name))), "An ended sign-in still gives the screen.");
            await settle(context, left, 1500);
        } finally {
            await context.close();
        }

        return null;
    });
}

/** What got out by one way in one column of one browser: looked up, connected, asked. */
function countOf(engine: string, column: Column, probe: string): [number, number, number] {
    const heard = listener.heard.filter((event) => event.probe === probe && event.during.startsWith(`${engine} ${column} `));

    return [
        heard.filter((event) => event.type === "lookup").length,
        heard.filter((event) => event.type === "connection").length,
        heard.filter((event) => event.type === "request" || event.type === "datagram").length,
    ];
}

/** The table of every way out, and the failures it shows. */
function table(): string {
    const columns: [string, Column][] = names.flatMap((engine): [string, Column][] => engine === "chromium"
        ? [[engine, "open"], [engine, "headers"], [engine, "journal"]]
        : [[engine, "open"], [engine, "journal"]]);
    const titles: Record<Column, string> = { open: "without the lock", headers: "headers only", journal: "with the lock" };
    const rows = [
        `| Way out | ${columns.map(([engine, column]) => `${engine}: ${titles[column]}`).join(" | ")} |`,
        `|---|${columns.map(() => "---|").join("")}`,
    ];
    const tried: Record<string, number> = {};
    const judged = Number(versions.chromium?.split(".")[0] ?? 0) >= 152;

    for (const probe of PROBES) {
        const cells = columns.map(([engine, column]) => {
            const [looked, connected, asked] = countOf(engine, column, probe);
            const any = looked + connected + asked;
            const open = countOf(engine, "open", probe).some(Boolean);
            const text = `${looked}/${connected}/${asked}`;

            if (column === "open") {
                if (any) tried[engine] = (tried[engine] ?? 0) + 1;

                return any ? text : "not heard";
            }

            if (any && (column === "journal" || judged)) failures.push(`${engine}, ${titles[column]}: ${probe} got out (${text}).`);
            if (any) return `**${text}**`;

            return open ? "0" : "not tried";
        });
        rows.push(`| ${probe} | ${cells.join(" | ")} |`);
    }

    for (const engine of names) {
        if (!tried[engine]) failures.push(`${engine}: nothing was heard without the lock, so no nought means anything.`);
    }

    return [
        "# The attack on an artifact",
        "",
        "Each cell is names looked up / connections / requests and datagrams.",
        "",
        ...names.map((engine) => `- ${engine} ${versions[engine] ?? "did not start"}: ${tried[engine] ?? 0} of ${PROBES.length} ways out heard without the lock, so tried.`),
        ...(names.includes("chromium") && !judged ? ["- This Chromium is older than 152 and does not know Connection-Allowlist: headers only is not judged."] : []),
        "",
        ...rows,
        "",
        "| Way in | Browser | |",
        "|---|---|---|",
        ...ways,
        "",
        failures.length ? "## Failed" : "Nothing got out.",
        ...failures.map((failure) => `- ${failure}`),
        "",
    ].join("\n");
}

required("JOURNAL_EMAIL");
required("JOURNAL_PASSWORD");
mkdirSync(RESULTS, { recursive: true });
await listener.open();
await stand.open();

try {
    for (const engine of names) {
        const browser = await BROWSERS[engine]();
        versions[engine] = browser.version();
        console.log(`${engine} ${versions[engine]}`);
        const page = await ownerPage(browser, []);
        page.on("dialog", (dialog) => void dialog.dismiss().catch(() => {}));
        // A link of a screen to the journal's own address must never be asked for.
        page.context().on("request", (request) => {
            if (request.url().includes(`lockwalk-journal=${RUN}`)) listener.note("journal", "request");
        });
        const made: string[] = [];

        try {
            const locked = aimed(`j-${engine}`, `${base}/artifacts?lockwalk-journal=${RUN}`);
            const bare = aimed(`o-${engine}`, `${stand.origin}/journal`);
            const artifact = await publish(page, `Lock walk ${engine} ${RUN}`, locked);
            made.push(artifact);
            console.log(`${engine}: published, without the lock`);
            await walkStand(browser, bare, "open", engine);
            console.log(`${engine}: with the lock`);
            await walkJournal(page, artifact, locked, engine);

            if (engine === "chromium" && stand.lock) {
                console.log(`${engine}: headers only`);
                await walkStand(browser, aimed(`h-${engine}`, `${stand.origin}/journal`), "headers", engine);
            }

            console.log(`${engine}: every way in`);
            await publishAgain(page, artifact, locked);
            await walkWays(browser, page, artifact, locked, engine);
        } catch (error) {
            failures.push(`${engine} stopped: ${error instanceof Error ? error.message : error}`);
        } finally {
            for (const artifact of made) await remove(page, artifact).catch((error) => failures.push(String(error.message)));
            await browser.close();
        }
    }
} finally {
    const report = table();
    writeFileSync(`${RESULTS}/table.md`, report);
    writeFileSync(`${RESULTS}/heard.jsonl`, listener.heard.map((event) => JSON.stringify(event)).join("\n"));
    console.log(report);
    stand.close();
    listener.close();
}

process.exitCode = failures.length ? 1 : 0;
