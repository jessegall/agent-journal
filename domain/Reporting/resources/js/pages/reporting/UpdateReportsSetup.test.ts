// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import UpdateReportsSetup from "./UpdateReportsSetup.vue";

const post = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ router: { post, visit: vi.fn(), on: vi.fn() } }));

const page = {
    cursor: {
        runId: "01J0000000000000000000RUN1",
        revision: 3,
        stepKey: "about",
        setupTitle: "Update reports",
        stage: 1,
        stageCount: 1,
        isLast: true,
        dismissLabel: "Skip",
    },
    layout: { title: "Update reports", line: "A line", options: [], isCentred: true, isWide: false },
    switchItem: { key: "update-reports", label: "Update reports", line: "On.", href: null, icon: null, mark: null, markLabel: null },
    intervalItem: { key: "interval", label: "How often", line: null, href: null, icon: null, mark: null, markLabel: null },
    intervalOptions: [{ value: 4, label: "Every 4 hours" }],
    reporter: { owner: "owner-key", group: "reporter", revision: 7, isOn: true, intervalHours: 4 },
};

function switchValuesOf(enabled: boolean): Record<string, unknown> {
    return { owner: "owner-key", group: "reporter", revision: 7, enabled };
}

describe("the update reports setup", () => {
    it("turns update reports off when the switch is on", async () => {
        post.mockClear();
        const view = mount(UpdateReportsSetup, { props: page });

        await view.get("[data-reporter-switch] [role=switch]").trigger("click");

        expect(post).toHaveBeenCalledWith(expect.any(String), switchValuesOf(false), expect.anything());
    });

    it("turns update reports on when the switch is off", async () => {
        post.mockClear();
        const off = { ...page, reporter: { ...page.reporter, isOn: false } };
        const view = mount(UpdateReportsSetup, { props: off });

        await view.get("[data-reporter-switch] [role=switch]").trigger("click");

        expect(post).toHaveBeenCalledWith(expect.any(String), switchValuesOf(true), expect.anything());
    });
});
