// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it } from "vitest";
import { computed } from "vue";
import type { NavigationGroupData } from "@/generated/types/all";
import SidebarGroup from "./SidebarGroup.vue";
import { SIDEBAR_IS_MINI } from "./sidebarMini";

const FOLDED: NavigationGroupData = { key: "more", label: "More", icon: "layers" };
const HEADING: NavigationGroupData = { key: "shelves", label: "Shelves", icon: null };

function mounted(group: NavigationGroupData, { holdsCurrent = false, isMini = false } = {}) {
    return mount(SidebarGroup, {
        props: { group, holdsCurrent },
        slots: { default: "<p>Inside</p>" },
        global: { provide: { [SIDEBAR_IS_MINI as symbol]: computed(() => isMini) } },
    });
}

describe("a group of the sidebar", () => {
    beforeEach(() => window.localStorage.clear());

    it("folds its pages away under a row with an icon until that is pressed", async () => {
        const view = mounted(FOLDED);
        const row = view.get("[data-navigation-group]");

        expect(row.text()).toBe("More");
        expect(row.attributes("aria-expanded")).toBe("false");
        expect(view.text()).not.toContain("Inside");

        await row.trigger("click");

        expect(row.attributes("aria-expanded")).toBe("true");
        expect(view.text()).toContain("Inside");
    });

    it("shows what stands under a heading until that is folded, which the browser keeps", async () => {
        const view = mounted(HEADING);

        expect(view.text()).toContain("Inside");

        await view.get("[data-navigation-group]").trigger("click");

        expect(view.text()).not.toContain("Inside");
        view.unmount();

        const again = mounted(HEADING);

        await again.vm.$nextTick();
        expect(again.get("[data-navigation-group]").attributes("aria-expanded")).toBe("false");
    });

    it("opens once one of its pages opens", async () => {
        const view = mounted(FOLDED);

        await view.setProps({ holdsCurrent: true });

        expect(view.text()).toContain("Inside");
    });

    it("shows what stands under a heading in the narrow sidebar, without the heading", () => {
        const view = mounted(HEADING, { isMini: true });

        expect(view.find("[data-navigation-group]").exists()).toBe(false);
        expect(view.text()).toContain("Inside");
    });
});
