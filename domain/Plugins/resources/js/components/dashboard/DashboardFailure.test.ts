// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { ProjectDashboardData } from "@generated/types/plugins";
import DashboardNone from "./DashboardNone.vue";
import DashboardNotice from "./DashboardNotice.vue";

const WORDS = "open /tmp/input.json: no such file";

const dashboard = {
    failure: WORDS,
    busySince: null,
    madeAt: null,
    newerCheckAt: null,
    refreshHref: "/refresh",
} as ProjectDashboardData;

describe("a dashboard that failed", () => {
    it.each([DashboardNone, DashboardNotice])("keeps the words of the program under Details", async (component) => {
        const view = mount(component, { props: { dashboard } });

        expect(view.get("[data-dashboard-refresh]").text()).toContain("Try again");
        expect(view.text()).not.toContain(WORDS);

        await view.get("[data-folded-section]").trigger("click");

        expect(view.get("[data-dashboard-failure]").text()).toBe(WORDS);
    });
});
