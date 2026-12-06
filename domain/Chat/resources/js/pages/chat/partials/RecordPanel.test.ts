// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { DockCardEnvelope } from "@generated/types/chat";
import RecordPanel from "./RecordPanel.vue";

const card: DockCardEnvelope = {
    version: 1,
    entryId: "line-1",
    source: { type: "sequences.sequence-run", id: "1" },
    accessibleName: "Run 1",
    header: { title: "Run 1", value: "", icon: "term", state: null, details: [], width: "fitted" },
    open: null,
    root: { type: "stack", key: "root", children: [{ type: "subtitle", key: "line", text: "Step 1" }] },
};

afterEach(() => {
    vi.useRealTimers();
    document.body.innerHTML = "";
});

describe("the record panel", () => {
    it("asks to close only once its fade out has run", async () => {
        vi.useFakeTimers();
        const overlay = document.createElement("div");
        overlay.id = "overlay-layer";
        document.body.append(overlay);
        const panel = mount(RecordPanel, { props: { card }, global: { stubs: { transition: false } } });
        await vi.advanceTimersByTimeAsync(200);

        // The panel is drawn in the overlay layer, outside the mounted wrapper.
        document.body.querySelector<HTMLButtonElement>('button[aria-label="Close Run 1"]')?.click();
        const closedAtOnce = panel.emitted("close") !== undefined;
        await vi.advanceTimersByTimeAsync(200);

        expect(closedAtOnce).toBe(false);
        expect(panel.emitted("close")).toHaveLength(1);
        panel.unmount();
    });
});
