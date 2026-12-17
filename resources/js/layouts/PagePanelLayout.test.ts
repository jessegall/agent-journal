// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, nextTick } from "vue";
import type { PagePanelData } from "@/generated/types/core";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    router: { visit: (...visited: unknown[]) => visit(...visited) },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { menuHosted } = await import("@shared/testing/pageActionHost");

const { default: PagePanelLayout } = await import("./PagePanelLayout.vue");
const { showPanelViewOptions } = await import("@shared/panelViewOptions");

const panel: PagePanelData = {
    key: "page",
    label: "Beside the page",
    tabs: [
        { key: "first", label: "First", icon: "activity", href: "/pages/1/first" },
        { key: "second", label: "Second", icon: "file", href: "/pages/1/second" },
    ],
    closeLabel: "Close the panel",
    openLabel: "Open panel",
    widthLabel: "Resize the panel",
    menu: null,
};
const slots = { default: "<p>The page</p>", panel: "<p>The child page</p>" };

function draw(given: Partial<PagePanelData> = {}, isPanelAlone = false) {
    return mount(menuHosted(PagePanelLayout), { props: { panel: { ...panel, ...given }, isPanelAlone }, slots });
}

describe("PagePanelLayout", () => {
    beforeEach(() => {
        visit.mockClear();
        window.localStorage.clear();
    });

    it("draws the page alone while no child page is open, with one button that opens the first", () => {
        const view = draw();
        const opener = view.get("[data-panel-opener]");

        expect(view.text()).toBe("The page");
        expect(opener.attributes("href")).toBe("/pages/1/first");
        expect(opener.attributes("aria-label")).toBe("Open panel");
        expect(draw({ openKey: "first" }).find("[data-panel-opener]").exists()).toBe(false);
    });

    it("draws the open child page beside the page, with every child page a link on its tab", () => {
        const view = draw({ openKey: "first" });
        expect(view.get("[data-page-panel]").text()).toContain("The child page");

        const tabs = view.findAll("[data-page-panel-tabs] [role=tab]");
        expect(tabs.map((tab) => tab.attributes("href"))).toEqual(["/pages/1/first", "/pages/1/second"]);
    });

    it("gives the open child page the place of the page, which stays as it is", () => {
        const view = draw({ openKey: "first" }, true);

        expect(view.get("p").element.parentElement?.classList.contains("hidden")).toBe(true);
        expect(view.find('[role="separator"]').exists()).toBe(false);
        expect(view.get("[data-page-panel]").text()).toContain("The child page");
    });

    it("opens as wide as the viewer left it at this sort of page", async () => {
        window.localStorage.setItem("page-panel-share:page", "0.4");
        const view = draw({ openKey: "first" });
        await nextTick();

        expect(view.get("p").element.parentElement?.style.flex).toContain("40%");
    });

    it("holds the open tab's view options and Close in its one menu, and Close closes the panel", async () => {
        const choose = vi.fn();
        const option = { label: "Lines", choices: [{ key: "open", label: "Open" }], chosen: "open", choose };
        const tab = defineComponent({
            setup: () => showPanelViewOptions(() => [option]),
            template: "<p>The child page</p>",
        });
        const view = mount(menuHosted(PagePanelLayout), {
            props: { panel: { ...panel, openKey: "first", closeHref: "/pages/1" }, isPanelAlone: false },
            slots: { default: "<p>The page</p>", panel: tab },
            attachTo: document.body,
        });

        await nextTick();

        expect(view.findAll("[data-page-panel] header [data-panel-menu]")).toHaveLength(1);
        expect(view.find("[data-page-panel] header [data-item-menu]").exists()).toBe(false);
        expect(view.find('[data-page-panel] header [aria-label="Close the panel"]').exists()).toBe(false);

        await view.get("[data-panel-menu] button").trigger("click");

        const items = [...document.body.querySelectorAll<HTMLElement>('[role="menuitemradio"], [role="menuitem"]')];

        expect(items.map((item) => item.textContent?.trim())).toEqual(["Open", "Close the panel"]);

        items[0].click();
        items[1].click();

        expect(choose).toHaveBeenCalledWith("open");
        expect(visit).toHaveBeenCalledWith("/pages/1", expect.objectContaining({ preserveState: true }));

        view.unmount();
    });

    it("marks its header with Close panel when it can close, and offers no menu where there is nothing in it", () => {
        const menu = { key: "panel", subject: "notes", forms: [], groups: [] };
        const view = draw({ openKey: "activity", closeHref: "/notes/n1", menu });

        expect(view.get("[data-page-panel] header").attributes("data-context-menu")).toMatch(/^instance\//);
        expect(draw({ openKey: "first" }).find("[data-panel-menu]").exists()).toBe(false);
    });
});
