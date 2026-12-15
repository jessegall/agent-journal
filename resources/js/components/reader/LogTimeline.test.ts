// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import LogTimeline from "@components/reader/LogTimeline.vue";
import type { TimelineData } from "@/generated/types/core";

const timeline: TimelineData = {
    title: "Log",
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
    it("groups the lines by day with their time and writer", () => {
        const view = mount(LogTimeline, { props: { timeline } });

        expect(view.findAll("[data-timeline-day]").map((day) => day.text())).toEqual(["Today", "Yesterday"]);
        expect(view.findAll("[data-timeline-entry]")).toHaveLength(3);
        expect(view.get("[data-section-count]").text()).toBe("3");
    });

    it("shows only the important lines while the filter is on", async () => {
        const view = mount(LogTimeline, { props: { timeline } });

        await view.get("[data-important-only]").setValue(true);

        const entries = view.findAll("[data-timeline-entry]");
        expect(entries).toHaveLength(1);
        expect(entries[0]?.text()).toContain("Both read the shop's time zone.");
        expect(view.findAll("[data-timeline-day]").map((day) => day.text())).toEqual(["Today"]);
    });

    it("says so when the log is empty", () => {
        const view = mount(LogTimeline, { props: { timeline: { ...timeline, days: [] } } });

        expect(view.text()).toContain("Nothing logged yet.");
    });
});
