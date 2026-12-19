// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import LogTimeline from "./LogTimeline.vue";
import type { TimelineData } from "@generated/types/tasks";

const { reload } = vi.hoisted(() => ({ reload: vi.fn() }));

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    router: { reload },
}));

const timeline: TimelineData = {
    title: "Log",
    count: 3,
    isImportantOnly: false,
    nextLineCount: null,
    moreLabel: "Show older lines",
    importantLabel: "Important",
    importantOnlyLabel: "Important only",
    emptyText: "Nothing logged yet.",
    days: [
        {
            label: "Today",
            entries: [
                { time: "14:32", writer: "Nora", text: "The mail shows the time.", isImportant: false },
                { time: "13:50", writer: "Nora", text: "Both read the shop's time zone.", isImportant: true },
            ],
        },
        {
            label: "Yesterday",
            entries: [{ time: "15:02", writer: "Nora", text: "Started.", isImportant: false }],
        },
    ],
};

describe("LogTimeline", () => {
    beforeEach(() => reload.mockClear());

    it("groups the lines by day with their time and writer", () => {
        const view = mount(LogTimeline, { props: { timeline } });

        expect(view.findAll("[data-timeline-day]").map((day) => day.text())).toEqual(["Today", "Yesterday"]);
        expect(view.findAll("[data-timeline-entry]")).toHaveLength(3);
        expect(view.get("[data-section-count]").text()).toBe("3");
    });

    it("asks for the important lines, and for older ones while there are any", async () => {
        const view = mount(LogTimeline, { props: { timeline } });

        expect(view.find("[data-more-lines]").exists()).toBe(false);

        await view.get("[data-important-only]").setValue(true);

        expect(reload).toHaveBeenLastCalledWith(
            expect.objectContaining({ only: ["timeline"], data: { important: "1", lines: undefined } }),
        );

        await view.setProps({ timeline: { ...timeline, nextLineCount: 100 } });
        await view.get("[data-more-lines]").trigger("click");

        expect(reload).toHaveBeenLastCalledWith(expect.objectContaining({ only: ["timeline"], data: { lines: 100 } }));
    });

    it("says so when the log is empty", () => {
        const view = mount(LogTimeline, { props: { timeline: { ...timeline, count: 0, days: [] } } });

        expect(view.text()).toContain("Nothing logged yet.");
    });
});
