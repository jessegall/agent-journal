// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { PagePanelData } from "@/generated/types/core";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { visit: (...visited: unknown[]) => visit(...visited) },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: PagePanelLayout } = await import("./PagePanelLayout.vue");

const panel: PagePanelData = {
    label: "Beside the page",
    tabs: [
        { key: "first", label: "First", icon: "activity", href: "/pages/1/first" },
        { key: "second", label: "Second", icon: "file", href: "/pages/1/second" },
    ],
    closeLabel: "Close the panel",
    widthLabel: "Resize the panel",
};
const slots = { default: "<p>The page</p>", panel: "<p>The child page</p>" };

function draw(given: Partial<PagePanelData> = {}) {
    return mount(PagePanelLayout, { props: { panel: { ...panel, ...given } }, slots });
}

describe("PagePanelLayout", () => {
    beforeEach(() => visit.mockClear());

    it("draws the page alone while no child page is open", () => {
        const view = draw();

        expect(view.text()).toBe("The page");
    });

    it("draws the open child page beside the page, with every child page a link on its tab", () => {
        const view = draw({ openKey: "first" });
        expect(view.get("[data-page-panel]").text()).toContain("The child page");

        const tabs = view.findAll("[data-page-panel-tabs] [role=tab]");
        expect(tabs.map((tab) => tab.attributes("href"))).toEqual(["/pages/1/first", "/pages/1/second"]);
    });

    it("closes to the page without its panel, and offers no close where there is none", async () => {
        const closable = draw({ openKey: "first", closeHref: "/pages/1" });
        await closable.get('[aria-label="Close the panel"]').trigger("click");

        expect(visit).toHaveBeenCalledWith("/pages/1", expect.objectContaining({ preserveState: true }));
        expect(draw({ openKey: "first" }).find('[aria-label="Close the panel"]').exists()).toBe(false);
    });
});
