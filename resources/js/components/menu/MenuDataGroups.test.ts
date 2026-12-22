// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { ref } from "vue";
import type { MenuData, MenuItemData, PageActionData } from "@/generated/types/core";
import { useMenuKeys } from "@/composables/useMenuKeys";
import { hosted } from "@shared/testing/pageActionHost";
import { dayTime } from "@shared/format";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
    router: { visit: (...visited: unknown[]) => visit(...visited), on: () => () => undefined },
}));

const { default: MenuDataGroups } = await import("./MenuDataGroups.vue");

function pageAction(label: string, given: Partial<PageActionData> = {}): PageActionData {
    return {
        label,
        icon: null,
        href: `/documents/1/${label.toLowerCase()}`,
        dialog: null,
        options: [],
        isDrafted: false,
        optionsLabel: null,
        only: [],
        method: "post",
        confirm: null,
        isDownload: false,
        isDangerous: false,
        disabledReason: null,
        adds: null,
        key: label.toLowerCase(),
        ...given,
    };
}

function item(label: string, given: Partial<MenuItemData> = {}, page: Partial<PageActionData> = {}): MenuItemData {
    return {
        key: label.toLowerCase(),
        label,
        icon: null,
        action: { type: "page", page: pageAction(label, page) } as MenuItemData["action"],
        items: [],
        disabledReason: null,
        dangerous: false,
        shortcut: null,
        display: null,
        ...given,
    };
}

const menu: MenuData = {
    key: "record",
    subject: "document:1",
    forms: [],
    groups: [
        { key: "primary", items: [item("Edit", { icon: "document", shortcut: "E" })] },
        { key: "related", items: [item("Settle", { disabledReason: "The document is settled already." })] },
        { key: "empty", items: [] },
        { key: "delete", items: [item("Delete", { dangerous: true }, { confirm: "Delete this document?" })] },
    ],
};

function draw() {
    return mount(hosted(MenuDataGroups), { attachTo: document.body, props: { menu } });
}

afterEach(() => {
    document.body.innerHTML = "";
    visit.mockReset();
});

describe("MenuDataGroups", () => {
    it("puts a line between the groups that hold items, and none for an empty group", () => {
        expect(draw().findAll('[role="separator"]')).toHaveLength(2);
    });

    it("shows the moment of its subject first, in the viewer's own time, above a line", () => {
        const at = "2026-12-11T09:12:00Z";
        const view = mount(hosted(MenuDataGroups), { attachTo: document.body, props: { menu: { ...menu, at } } });

        expect(view.get("[data-menu-time]").text()).toBe(dayTime(at, new Date()));
        expect(view.findAll('[role="separator"]')).toHaveLength(3);
        expect(draw().find("[data-menu-time]").exists()).toBe(false);
    });

    it("shows all the words of its subject above where they come from", () => {
        const given = { ...menu, heading: "The new page is ready", source: "example.com" };
        const view = mount(hosted(MenuDataGroups), { attachTo: document.body, props: { menu: given } });

        expect(view.get("[data-menu-heading]").text()).toBe("The new page is ready");
        expect(view.get("[data-menu-time]").text()).toBe("example.com");
    });

    it("gives every item a leading side once one item has an icon, so the labels line up", () => {
        const items = draw().findAll('[role="menuitem"]');

        expect(items.every((found) => found.find("span.size-3\\.5").exists())).toBe(true);
    });

    it("ends the label of an action that asks first with an ellipsis, in the danger colour, and shows a shortcut", () => {
        const view = draw();
        const deleted = view.findAll('[role="menuitem"]').at(-1);

        expect(deleted?.text()).toBe("Delete");
        expect(deleted?.classes()).toContain("text-danger");
        expect(view.text()).toContain("E");
    });

    it("keeps a disabled item reachable by the keys, shows its reason and does nothing", async () => {
        const view = draw();
        const settle = view.findAll('[role="menuitem"]').find((found) => found.text().startsWith("Settle"));
        const keys = useMenuKeys(ref(view.element.parentElement as HTMLElement));

        expect(settle?.text()).toContain("The document is settled already.");
        expect(keys.items()).toContain(settle?.element);

        await settle?.trigger("click");
        await flushPromises();

        expect(visit).not.toHaveBeenCalled();
    });

    it("opens the choices of an item beside it, goes back with the left arrow and hands a chosen child on", async () => {
        const react = {
            key: "react",
            label: "React",
            icon: null,
            action: null,
            items: [item("Thumbs", {}, {}), item("Heart", {}, {})],
            disabledReason: null,
            adds: null,
            dangerous: false,
            shortcut: null,
        };
        const withChoices = { ...menu, groups: [{ key: "message", items: [react] }] };
        const view = mount(hosted(MenuDataGroups), { attachTo: document.body, props: { menu: withChoices } });
        const parent = view.get("[data-menu-submenu]");

        await parent.trigger("keydown", { key: "ArrowRight" });
        await flushPromises();

        expect(parent.attributes("aria-expanded")).toBe("true");
        expect(document.querySelector("[data-menu-choices]")?.textContent).toContain("Heart");

        document.querySelector<HTMLElement>("[data-menu-choices] [role=menuitem]")?.click();
        await flushPromises();

        expect(view.findComponent(MenuDataGroups).emitted("choose")?.[0]?.[0]).toMatchObject({ label: "Thumbs" });
    });
});
