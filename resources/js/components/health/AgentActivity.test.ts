// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick } from "vue";

let shown: (event: { subject: string; rows: object[] }) => void = () => {};

vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, listener: typeof shown) => (shown = listener),
}));

vi.mock("@inertiajs/vue3", () => ({
    InfiniteScroll: defineComponent({
        setup:
            (_props, { slots }) =>
            () =>
                h("div", slots.default?.()),
    }),
}));

const { default: AgentActivity } = await import("./AgentActivity.vue");

const activity = {
    items: [
        { key: "ada", name: "Ada", starts: 4 },
        { key: "ben", name: "Ben", starts: 0 },
        { key: "cy", name: "Cy", starts: null },
    ],
};

function cells(view: ReturnType<typeof mount>): string[] {
    return view.findAll("[data-data-table-row]").map((row) => row.text().replace(/\s+/g, " "));
}

describe("the table of what agents do", () => {
    it("shows zero when measured and a dash when unknown", () => {
        const view = mount(AgentActivity, { props: { activity, subject: "health" } });

        expect(cells(view)).toEqual([
            expect.stringMatching(/Ada\s*4/),
            expect.stringMatching(/Ben\s*0/),
            expect.stringMatching(/Cy\s*—/),
        ]);
    });

    it("changes only the rows of its own table that came in a broadcast", async () => {
        const view = mount(AgentActivity, { props: { activity, subject: "health" } });

        shown({ subject: "machine", rows: [{ key: "ada", name: "Ada", starts: 90 }] });
        shown({ subject: "health", rows: [{ key: "ben", name: "Ben", starts: 60 }] });
        await nextTick();

        expect(cells(view)).toEqual([
            expect.stringMatching(/Ben\s*60/),
            expect.stringMatching(/Ada\s*4/),
            expect.stringMatching(/Cy/),
        ]);
    });

    it("says there is no activity yet", () => {
        const view = mount(AgentActivity, { props: { activity: { items: [] }, subject: "health" } });

        expect(view.text()).toContain("No activity yet");
    });
});
