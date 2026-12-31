import assert from "node:assert/strict";
import type { Browser } from "playwright";
import { measuredFaults } from "./measure.ts";

const STRAIGHT = `<div data-settings-band style="border-bottom:1px solid #ccc;padding:0 32px">
    <div style="display:flex;align-items:center;min-height:60px">
        <div data-settings-text style="flex:1">Theme</div><div data-settings-end><img style="width:20px;height:20px"></div>
    </div>
</div>`;

const CROOKED = {
    "a line with a gap": STRAIGHT.replace("border-bottom", "margin:0 32px;padding:0;border-bottom"),
    "words beside the edge": STRAIGHT.replace("Theme", '<span style="padding-left:14px">Theme</span>'),
    "a control before the edge": STRAIGHT.replace(
        "<div data-settings-end>",
        '<div data-settings-end style="margin-right:38px">',
    ),
    "more room below": STRAIGHT.replace("align-items:center", "align-items:flex-start"),
    "a page that is too wide": `${STRAIGHT}<div style="width:2000px;height:1px"></div>`,
};

/** Proves on pages made here that the measure passes a straight page and names each fault. */
export async function proveMeasure(browser: Browser): Promise<void> {
    const page = await browser.newPage({ viewport: { width: 1000, height: 600 } });

    async function faultsOf(items: string): Promise<string[]> {
        const item = items.replaceAll("data-settings-band", "data-settings-item data-settings-band");

        await page.setContent(`<body style="margin:0"><div data-settings-page><div>
            <div data-settings-scroll style="overflow-x:auto">${item}</div></div></div></body>`);

        return page.evaluate(measuredFaults);
    }

    assert.deepEqual(await faultsOf(STRAIGHT), [], "A straight page has no faults.");

    for (const [name, items] of Object.entries(CROOKED)) {
        assert.notEqual((await faultsOf(items)).length, 0, `The measure finds ${name}.`);
    }

    await page.close();
}
