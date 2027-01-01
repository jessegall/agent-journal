// Walks one step of the trial in a headless browser: node walk.mjs <step> <secret> [password]
import { chromium } from "playwright";

const [step, secret, password = ""] = process.argv.slice(2);
const address = "https://journal.example/view";
let failed = false;

const browser = await chromium.launch();
const context = await browser.newContext({ ignoreHTTPSErrors: true });

function report(isRight, words) {
    console.log(`${isRight ? "yes" : "no "}  ${words}`);
    if (!isRight) failed = true;
}

async function opened(link) {
    const page = await context.newPage();
    await page.goto(`${address}#${link}`);
    return page;
}

async function says(page, pattern, words) {
    const status = page.locator("#status");
    try {
        await status.filter({ hasText: pattern }).waitFor({ timeout: 15000 });
        report(true, words);
    } catch {
        report(false, `${words} (the page says "${await status.textContent()}")`);
    }
}

async function shows(page, words) {
    try {
        await page.frameLocator("#stage iframe").locator("h1", { hasText: "Orders" }).waitFor({ timeout: 15000 });
        report(true, words);
    } catch {
        report(false, `${words} (the page says "${await page.locator("#status").textContent()}")`);
    }
}

async function enter(page, words) {
    await page.locator("#password").fill(words);
    await page.locator("#unlock").click();
}

const steps = {
    async open() {
        await shows(await opened(secret), "a link without a password shows the screen");
    },
    async gone() {
        await says(await opened(secret), /unavailable/, "a replaced or revoked link is unavailable");
    },
    async locked() {
        const page = await opened(secret);
        await says(page, /Password (needed|required)/, "a link with a password asks for it");
        await enter(page, "not-the-password");
        await says(page, /(Wrong|Incorrect) password/, "a wrong password is refused");
        await enter(page, password);
        await shows(page, "the right password shows the screen");
    },
    async updated() {
        const page = await opened(secret);
        await says(page, /Password (needed|required)/, "after an update the same link asks for the same password");
        await enter(page, password);
        try {
            await page.frameLocator("#stage iframe").locator("p", { hasText: "Second version" }).waitFor({ timeout: 15000 });
            report(true, "and shows the new text");
        } catch {
            report(false, `the new text is not shown (the page says "${await page.locator("#status").textContent()}")`);
        }
    },
    async limited() {
        const page = await opened("A".repeat(43));
        await says(page, /unavailable/, "a made-up link is unavailable");
        await page.evaluate(async () => {
            for (let number = 0; number < 70; number++) {
                await fetch("/view/open", {
                    method: "POST",
                    mode: "same-origin",
                    headers: { "Content-Type": "application/json", "Journal-View-Open": "1" },
                    body: JSON.stringify({ secret: "E".repeat(43), position: 1 }),
                });
            }
        });
        await says(await opened("I".repeat(43)), /Try again later/, "after many wrong tries: Try again later");
        const locked = await opened(secret);
        await says(locked, /Password (needed|required)/, "over the limit the right link still asks");
        await enter(locked, password);
        await shows(locked, "over the limit the right password still shows the screen");
    },
};

await steps[step]();
await browser.close();
process.exit(failed ? 1 : 0);
