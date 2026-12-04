// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import TerminalBlock from "@components/display/TerminalBlock.vue";

/**
 * A terminal of the given heights with lines that changed, shown again after its lines scroll to the given place.
 */
async function terminalAfterNewLines(scrolledTo: number, isPointedAt: boolean): Promise<HTMLElement> {
    const block: VueWrapper = mount(TerminalBlock, { props: { language: "stdout" }, slots: { default: "1\n2" } });
    const lines = block.get("[data-terminal-lines]").element as HTMLElement;
    Object.defineProperty(lines, "clientHeight", { value: 100 });
    Object.defineProperty(lines, "scrollHeight", { value: 500, configurable: true });
    lines.scrollTop = scrolledTo;
    await block.get("[data-terminal-lines]").trigger("scroll");

    if (isPointedAt) await block.get("[data-terminal-block]").trigger("pointerenter");

    Object.defineProperty(lines, "scrollHeight", { value: 600 });
    await block.setProps({ language: "stderr" });

    return lines;
}

describe("TerminalBlock", () => {
    it("follows new lines while it shows its newest ones and the pointer is elsewhere", async () => {
        const lines = await terminalAfterNewLines(400, false);

        expect(lines.scrollTop).toBe(600);
    });

    it("keeps its place for new lines when it was scrolled up or the pointer is over it", async () => {
        const scrolledUp = await terminalAfterNewLines(200, false);
        const pointedAt = await terminalAfterNewLines(400, true);

        expect([scrolledUp.scrollTop, pointedAt.scrollTop]).toEqual([200, 400]);
    });

    it("names its stream above its lines, with rounded corners unless it sits flush", () => {
        const rounded = mount(TerminalBlock, { props: { language: "stdout" }, slots: { default: "1\n2" } });
        const flush = mount(TerminalBlock, {
            props: { language: "stderr", flush: true },
            slots: { default: "failed" },
        });

        expect(rounded.text()).toContain("stdout");
        expect(rounded.get("[data-terminal-block]").classes()).toContain("rounded-field");
        expect(flush.get("[data-terminal-block]").classes()).not.toContain("rounded-field");
        expect(flush.text()).toContain("failed");
    });

    it("says when it is scrolled to its top", async () => {
        const block = mount(TerminalBlock, { props: { language: "stdout" }, slots: { default: "1\n2" } });
        const lines = block.get("[data-terminal-lines]");

        (lines.element as HTMLElement).scrollTop = 0;
        await lines.trigger("scroll");

        expect(block.emitted("reachedTop")).toHaveLength(1);
    });
});
