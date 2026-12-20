/**
 * Sends a message in a chat and measures every frame until its answer stands there: the list never scrolls sideways, a
 * bubble keeps its width, the text being written grows evenly, and its message takes its exact place.
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... CHAT=<chat id> \
 *       PROMPT="Search the web for ..." node --experimental-strip-types tools/chat-frame-walk/walk.ts
 */
import assert from "node:assert/strict";
import { chromium, type Page } from "playwright";
import { base, ownerPage, required } from "../walk-session/session.ts";

const GROWTH_LIMIT = 320;
const REPLY_LIMIT_MS = 180_000;

type Bubble = { top: number; width: number; height: number };

type Frame = { at: number; overflow: number; writing: Bubble | null; newest: Bubble | null };

/** Starts noting each frame of the open chat on the page. */
async function recordFrames(page: Page): Promise<void> {
    await page.evaluate(() => {
        const log = document.querySelector<HTMLElement>("[role=log]")!;
        const frames: unknown[] = [];

        const bubbleOf = (turns: string) => {
            const bubble = [...log.querySelectorAll<HTMLElement>(`${turns}:not([hidden]) [data-chat-bubble]`)].at(-1);
            const area = bubble?.getBoundingClientRect();

            return area ? { top: area.top, width: area.width, height: area.height } : null;
        };

        const note = () => {
            frames.push({
                at: Math.round(performance.now()),
                overflow: log.scrollWidth - log.clientWidth,
                writing: bubbleOf("[data-turn-writing]"),
                newest: bubbleOf("[data-turn]"),
            });
            requestAnimationFrame(note);
        };

        Object.assign(window, { chatFrames: frames });
        note();
    });
}

/** What a reader would see as a jump, with the moment it happened. */
function jumpsIn(frames: Frame[]): string[] {
    const jumps: string[] = [];

    for (const [index, frame] of frames.entries()) {
        const before = frames[index - 1];

        if (frame.overflow > 0) jumps.push(`${frame.at}: the chat scrolls ${frame.overflow} px sideways`);
        if (!before?.writing) continue;

        if (!frame.writing) {
            const shift = Math.abs((frame.newest?.top ?? 0) - before.writing.top);
            if (shift > 1) jumps.push(`${frame.at}: the message stands ${shift} px from the text it replaces`);
            continue;
        }

        const growth = frame.writing.height - before.writing.height;
        if (Math.abs(frame.writing.width - before.writing.width) > 1)
            jumps.push(`${frame.at}: the bubble changes width`);
        if (growth > GROWTH_LIMIT) jumps.push(`${frame.at}: the text grows ${growth} px in one frame`);
        if (growth < -GROWTH_LIMIT) jumps.push(`${frame.at}: the text loses ${-growth} px in one frame`);
    }

    return jumps;
}

const browser = await chromium.launch();

try {
    const page = await ownerPage(browser, []);
    await page.goto(`${base}/chats/${required("CHAT")}`);
    const bubbles = page.locator("[data-turn] [data-chat-bubble]");
    await bubbles.last().waitFor();
    await recordFrames(page);

    await page.locator("textarea, [contenteditable=true]").last().fill(required("PROMPT"));
    await page.keyboard.press("Enter");
    await page.locator("[data-turn-writing]:not([hidden])").waitFor({ timeout: REPLY_LIMIT_MS });
    await page.locator("[data-turn-writing]:not([hidden])").waitFor({ state: "hidden", timeout: REPLY_LIMIT_MS });
    await page.waitForTimeout(1000);

    const frames = await page.evaluate(() => (window as unknown as { chatFrames: Frame[] }).chatFrames);

    assert.deepEqual(jumpsIn(frames), [], "The chat moves without a jump.");
    console.log(`No jump in ${frames.length} frames.`);
} finally {
    await browser.close();
}
