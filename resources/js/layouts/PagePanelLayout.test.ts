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
const { default: RecordBack } = await import("@components/reader/RecordBack.vue");
const { default: RecordClose } = await import("@components/reader/RecordClose.vue");
const { showPanelViewOptions } = await import("@shared/panelViewOptions");

const panel: PagePanelData = {
    key: "page",
    label: "Beside the page",
    tabs: [
        { key: "first", label: "First", icon: "activity", href: "/pages/1/first" },
        { key: "second", label: "Second", icon: "file", href: "/pages/1/second" },
    ],
    backLabel: "Back to list",
    closeLabel: "Close the panel",
    widthLabel: "Resize the panel",
    menu: null,
};
const slots = { default: "<p>The page</p>", panel: "<p>The child page</p>" };

async function nextFrames(): Promise<void> {
    await new Promise((resolve) => window.requestAnimationFrame(() => window.requestAnimationFrame(resolve)));
    await nextTick();
}

function draw(given: Partial<PagePanelData> = {}, isPanelAlone = false) {
    return mount(menuHosted(PagePanelLayout), { props: { panel: { ...panel, ...given }, isPanelAlone }, slots });
}

describe("PagePanelLayout", () => {
    beforeEach(() => {
        visit.mockClear();
        window.localStorage.clear();
    });

    it("draws the page alone while no child page is open, with nothing of the panel over it", () => {
        const view = draw();

        expect(view.text()).toBe("The page");
        expect(view.find("[data-page-panel]").exists()).toBe(false);
        expect(view.find("a").exists()).toBe(false);
    });

    it("draws the open child page beside the page, with every child page a link on its tab", () => {
        const view = draw({ openKey: "first" });
        expect(view.get("[data-page-panel]").text()).toContain("The child page");

        const tabs = view.findAll("[data-page-panel-tabs] [role=tab]");
        expect(tabs.map((tab) => tab.attributes("href"))).toEqual(["/pages/1/first", "/pages/1/second"]);
    });

    it("names an open child page that is no tab in place of the tabs", () => {
        const view = draw({ openKey: "third", heading: "Third" });

        expect(view.find("[data-page-panel-tabs]").exists()).toBe(false);
        expect(view.get("[data-page-panel] header").text()).toContain("Third");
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
        await nextFrames();

        expect(view.get("p").element.parentElement?.style.flex).toContain("40%");
    });

    it("gives the page its new width at once when a panel opens", () => {
        draw({ key: "sliding" }).unmount();
        const view = draw({ key: "sliding", openKey: "first" });

        expect((view.get("[data-page-panel-page]").element as HTMLElement).style.flex).toContain("460px");
    });

    it("gives the page its full width at once when the panel closes on the next page, while an empty panel slides out", async () => {
        draw({ key: "closing", openKey: "first" }).unmount();
        const view = draw({ key: "closing" });

        expect((view.get("[data-page-panel-page]").element as HTMLElement).style.flex).toContain("100%");
        expect(view.find("[data-page-panel-leaving]").exists()).toBe(true);

        await nextFrames();

        expect(view.find("[data-page-panel-leaving]").exists()).toBe(false);
    });

    it("keeps the width it had while it slides out on the same page", async () => {
        const width = vi.spyOn(HTMLElement.prototype, "offsetWidth", "get").mockImplementation(function (
            this: HTMLElement,
        ) {
            const page = this.parentElement?.querySelector<HTMLElement>("[data-page-panel-page]");

            return page?.style.flex.includes("100%") && !page.style.flex.includes("calc") ? 0 : 460;
        });
        const view = mount(menuHosted(PagePanelLayout), {
            props: { panel: { ...panel, openKey: "first" }, isPanelAlone: false },
            slots,
            global: { stubs: { transition: false } },
            attachTo: document.body,
        });
        const beside = view.get("[data-page-panel]").element as HTMLElement;

        await view.setProps({ panel: { ...panel }, isPanelAlone: false });

        expect(beside.style.width).toBe("460px");

        width.mockRestore();
        view.unmount();
    });

    it("holds the view options behind the dots after its tabs, and closes with the cross at the end", async () => {
        const choose = vi.fn();
        const option = { label: "Lines", choices: [{ value: "open", label: "Open" }], chosen: "lines", choose };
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

        const header = view.get("[data-page-panel] header").element;

        expect(view.findAll("[data-page-panel] header [data-panel-menu]")).toHaveLength(1);
        expect(header.lastElementChild?.hasAttribute("data-panel-close")).toBe(true);

        await view.get("[data-panel-menu] button").trigger("click");

        const items = [...document.body.querySelectorAll<HTMLElement>('[role="menuitemradio"], [role="menuitem"]')];

        expect(items.map((item) => item.textContent?.trim())).toEqual(["Open"]);

        items[0].click();
        expect(choose).toHaveBeenCalledWith("open");

        await view.get("[data-panel-close]").trigger("click");
        expect(visit).toHaveBeenCalledWith("/pages/1", expect.objectContaining({ preserveState: true }));

        view.unmount();
    });

    it("heads a panel without tabs with the open page's name", () => {
        const untabbed = { tabs: [], heading: "First", closeHref: "/pages/1" };
        const view = draw({ ...untabbed, openKey: "first" });

        expect(view.get("[data-panel-heading]").text()).toBe("First");
        expect(view.find("[data-page-panel-tabs]").exists()).toBe(false);
        expect(view.find("[data-panel-close]").exists()).toBe(true);
    });

    it("gives the header of an open record the place of the tabs, with the way back and Close", () => {
        const record = defineComponent({
            components: { RecordBack, RecordClose },
            template: "<header><RecordBack /><RecordClose /></header>",
        });
        const view = mount(menuHosted(PagePanelLayout), {
            props: {
                panel: { ...panel, openKey: "first", backHref: "/pages/1/first", closeHref: "/pages/1" },
                isPanelAlone: false,
            },
            slots: { default: "<p>The page</p>", panel: record },
        });

        expect(view.find("[data-page-panel-tabs]").exists()).toBe(false);
        expect(view.get("[data-reader-back]").attributes("href")).toBe("/pages/1/first");
        expect(view.get("[data-reader-back]").attributes("aria-label")).toBe("Back to list");
        expect(view.get("[data-record-close]").attributes("href")).toBe("/pages/1");
    });

    it("marks its header with the menu of its panel", () => {
        const menu = { key: "panel", subject: "notes", forms: [], groups: [] };
        const view = draw({ openKey: "activity", closeHref: "/notes/n1", menu });

        expect(view.get("[data-page-panel] header").attributes("data-context-menu")).toMatch(/^instance\//);
    });
});
