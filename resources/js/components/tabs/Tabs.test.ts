// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { h } from "vue";
import { Link } from "@inertiajs/vue3";
import Tabs from "@components/tabs/Tabs.vue";

const tabs = [
    { key: "brief", label: "Brief" },
    { key: "logs", label: "Logs", closable: true },
    { key: "proofs", label: "Proofs", count: 3 },
];

function mountTabs(props: Record<string, unknown> = {}) {
    const view = mount(Tabs, {
        attachTo: document.body,
        props: {
            tabs,
            modelValue: "brief",
            "onUpdate:modelValue": (value: string) => view.setProps({ modelValue: value }),
            ...props,
        },
        slots: {
            brief: () => h("p", "Brief text"),
            logs: () => h("p", "Log text"),
            proofs: () => h("p", "Proof text"),
        },
    });

    return view;
}

const settle = () => new Promise((resolve) => setTimeout(resolve));

describe("Tabs", () => {
    it("draws a tab that is a page of its own as Inertia's Link to its address, prefetched and keeping the scroll", () => {
        const view = mountTabs({
            tabs: [
                { key: "general", label: "General", href: "/agents/7" },
                { key: "sessions", label: "Sessions", href: "/agents/7/sessions" },
            ],
            modelValue: "general",
            keepsPageState: true,
        });
        const links = view.findAllComponents(Link);

        expect(links.map((link) => link.props("href"))).toEqual(["/agents/7", "/agents/7/sessions"]);
        expect(
            links.map((link) => [link.props("prefetch"), link.props("preserveScroll"), link.props("preserveState")]),
        ).toEqual([
            [true, true, true],
            [true, true, true],
        ]);
        expect(links[1].attributes("role")).toBe("tab");
    });

    it("binds each tab to its labelled panel and keeps one tab stop", () => {
        const view = mountTabs();
        const tabButtons = view.findAll('[role="tab"]');

        expect(view.find('[role="tablist"]').exists()).toBe(true);
        expect(tabButtons.map((tab) => tab.attributes("aria-selected"))).toEqual(["true", "false", "false"]);
        expect(tabButtons.map((tab) => tab.attributes("tabindex"))).toEqual(["0", "-1", "-1"]);

        const panel = view.get(`#${tabButtons[0].attributes("aria-controls")}`);

        expect(panel.attributes("role")).toBe("tabpanel");
        expect(panel.attributes("aria-labelledby")).toBe(tabButtons[0].attributes("id"));
        view.unmount();
    });

    it("moves with the arrows, Home and End, round the ends, and focuses the tab it reaches", async () => {
        const view = mountTabs();
        const list = view.get('[role="tablist"]');

        await list.trigger("keydown", { key: "ArrowRight" });
        await settle();
        expect(view.findAll('[role="tab"]')[1].attributes("aria-selected")).toBe("true");
        expect(document.activeElement).toBe(view.findAll('[role="tab"]')[1].element);

        await list.trigger("keydown", { key: "End" });
        await settle();
        expect(view.findAll('[role="tab"]')[2].attributes("aria-selected")).toBe("true");

        await list.trigger("keydown", { key: "ArrowRight" });
        await settle();
        expect(view.findAll('[role="tab"]')[0].attributes("aria-selected")).toBe("true");

        await list.trigger("keydown", { key: "ArrowLeft" });
        await settle();
        expect(view.findAll('[role="tab"]')[2].attributes("aria-selected")).toBe("true");
        view.unmount();
    });

    it("closes a closable tab on Delete, Backspace and a middle click, and names its close button", async () => {
        const view = mountTabs();
        const closable = view.findAll('[role="tab"]')[1];

        await closable.trigger("keydown", { key: "Delete" });
        await closable.trigger("keydown", { key: "Backspace" });
        await closable.trigger("auxclick", { button: 1 });
        expect(view.emitted("close")).toEqual([["logs"], ["logs"], ["logs"]]);
        const close = view.get('[aria-label="Close Logs"]');
        expect(closable.element.parentElement?.contains(close.element)).toBe(true);
        expect(closable.element.contains(close.element)).toBe(false);
        expect(close.attributes("tabindex")).toBe("-1");

        await view.findAll('[role="tab"]')[0].trigger("keydown", { key: "Delete" });
        expect(view.emitted("close")).toHaveLength(3);
        view.unmount();
    });

    it("draws the variants and the chosen line", () => {
        const pageHead = mountTabs({ variant: "pagehead", gap: 16, line: "quiet" });

        expect(pageHead.get('[role="tablist"]').classes()).toContain("h-13");
        expect(pageHead.get('[role="tablist"]').classes()).toContain("gap-4");
        expect(pageHead.get('[role="tab"][aria-selected="true"]').classes().join(" ")).toContain("border-3");
        expect(mountTabs({ variant: "filters" }).get('[role="tablist"]').classes()).toContain("px-4");
        pageHead.unmount();
    });
    it("draws only the tabs when it holds no panels", () => {
        const tabs = mount(Tabs, {
            props: { modelValue: "one", tabs: [{ key: "one", label: "One" }], hasPanels: false },
        });

        expect(tabs.find("[role='tab']").exists()).toBe(true);
        expect(tabs.find("[role='tabpanel']").exists()).toBe(false);
    });
    it("shows a tab's count only when it has one", () => {
        const tabs = mount(Tabs, {
            props: {
                modelValue: "one",
                tabs: [
                    { key: "one", label: "One", count: 3 },
                    { key: "two", label: "Two", count: null },
                ],
                hasPanels: false,
            },
        });

        const [counted, plain] = tabs.findAll("[role='tab']");

        expect(counted.text()).toContain("3");
        expect(plain.text()).toBe("Two");
    });

    it("scrolls the band to the chosen tab when it opens, when another is chosen and when the tabs change", async () => {
        const right: Record<string, number> = { Logs: 150, Proofs: 260 };
        vi.spyOn(HTMLElement.prototype, "getBoundingClientRect").mockImplementation(function (this: HTMLElement) {
            const name = Object.keys(right).find((label) => this.textContent?.trim().startsWith(label));
            const isBand = this.getAttribute("role") === "tablist";

            return { left: 0, right: isBand ? 100 : right[name ?? ""] } as DOMRect;
        });
        const view = mountTabs({ modelValue: "logs" });
        const band = view.find('[role="tablist"]').element;
        await settle();
        expect(band.scrollLeft).toBe(50);

        band.scrollLeft = 0;
        await view.setProps({ modelValue: "proofs" });
        await settle();
        expect(band.scrollLeft).toBe(160);

        band.scrollLeft = 0;
        await view.setProps({ tabs: [...tabs, { key: "more", label: "More" }] });
        await settle();
        expect(band.scrollLeft).toBe(160);
        vi.restoreAllMocks();
    });
    it("tells which tab went before which when a reorderable tab is dropped on the left half of another", async () => {
        const view = mountTabs({ reorderable: true });
        const [brief, , proofs] = view.findAll("[data-tab-key]");

        vi.spyOn(brief.element, "getBoundingClientRect").mockReturnValue({ left: 0, width: 100 } as DOMRect);

        await proofs.trigger("dragstart");
        await brief.trigger("drop", { clientX: 10 });

        expect(view.emitted("move")).toEqual([["proofs", "brief"]]);
    });

    it("tells the tab went last when it is dropped on the right half of the last tab", async () => {
        const view = mountTabs({ reorderable: true });
        const [brief, , proofs] = view.findAll("[data-tab-key]");

        vi.spyOn(proofs.element, "getBoundingClientRect").mockReturnValue({ left: 0, width: 100 } as DOMRect);

        await brief.trigger("dragstart");
        await proofs.trigger("drop", { clientX: 90 });

        expect(view.emitted("move")).toEqual([["brief", null]]);
    });

    it("does not drag a tab when the tabs are not reorderable", () => {
        const view = mountTabs();

        expect(view.find("[data-tab-key]").attributes("draggable")).toBeUndefined();
    });
});
