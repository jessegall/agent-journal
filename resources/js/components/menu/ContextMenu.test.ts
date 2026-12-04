// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

const visit = vi.fn();
const load = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { visit: (...args: unknown[]) => visit(...args), on: () => () => undefined },
    usePage: () => ({ props: {} }),
}));
vi.mock("@shared/loaders", () => ({
    load: (...args: unknown[]) => load(...args),
    LoaderCancelled: class extends Error {},
    shellContextMenu: { key: "shell.context-menu" },
}));

const { default: ContextMenu } = await import("@components/menu/ContextMenu.vue");

const menu = {
    key: "documents.document-actions",
    label: "Document actions",
    groups: [
        {
            key: "edit",
            items: [
                {
                    key: "documents.document-edit",
                    label: "Edit",
                    operation: { type: "route", href: "/documents/7/open", method: "POST" },
                },
            ],
        },
    ],
};

function surface(): HTMLElement {
    document.body.innerHTML = `<div data-context-menu="documents.document-actions" data-context-type="document"
        data-context-id="01jzzzzzzzzzzzzzzzzzzzzzzz"><span data-title>Design</span><input data-field /></div>`;

    return document.querySelector("[data-context-menu]")!;
}

afterEach(() => {
    document.body.innerHTML = "";
    visit.mockReset();
    load.mockReset();
});

describe("ContextMenu", () => {
    it("opens on a right click on a record surface, reads its menu and sends the chosen action", async () => {
        load.mockResolvedValue({ status: "ok", value: { menu } });
        const record = surface();
        const view = mount(ContextMenu, { attachTo: document.body });
        const event = new MouseEvent("contextmenu", { bubbles: true, cancelable: true, clientX: 10, clientY: 20 });

        record.querySelector("[data-title]")!.dispatchEvent(event);
        await flushPromises();

        expect(event.defaultPrevented).toBe(true);
        expect(load.mock.calls[0][1]).toEqual({
            key: "documents.document-actions",
            type: "document",
            id: "01jzzzzzzzzzzzzzzzzzzzzzzz",
        });

        await view
            .findAll('[role="menuitem"]')
            .find((item) => item.text() === "Edit")!
            .trigger("click");

        expect(visit.mock.calls[0][0]).toBe("/documents/7/open");
        expect(visit.mock.calls[0][1]).toMatchObject({ method: "post" });
        view.unmount();
    });

    it("leaves the browser's own menu to a field inside the surface", async () => {
        const record = surface();
        const view = mount(ContextMenu, { attachTo: document.body });
        const event = new MouseEvent("contextmenu", { bubbles: true, cancelable: true });

        record.querySelector("[data-field]")!.dispatchEvent(event);
        await flushPromises();

        expect(event.defaultPrevented).toBe(false);
        expect(load).not.toHaveBeenCalled();
        view.unmount();
    });

    it("switches the browser's own menu off outside any record and opens nothing there", async () => {
        surface();
        const outside = document.createElement("p");
        document.body.append(outside);
        const view = mount(ContextMenu, { attachTo: document.body });
        const event = new MouseEvent("contextmenu", { bubbles: true, cancelable: true });

        outside.dispatchEvent(event);
        await flushPromises();

        expect(event.defaultPrevented).toBe(true);
        expect(load).not.toHaveBeenCalled();
        view.unmount();
    });

    it("shows shimmering item lines while the menu is read", async () => {
        load.mockReturnValue(new Promise(() => undefined));
        const record = surface();
        const view = mount(ContextMenu, { attachTo: document.body });

        record.dispatchEvent(new MouseEvent("contextmenu", { bubbles: true, cancelable: true }));
        await flushPromises();

        expect(view.find("[data-menu-skeleton]").exists()).toBe(true);
        view.unmount();
    });

    it("says there are no actions when the record's menu is unavailable", async () => {
        load.mockResolvedValue({ status: "unavailable" });
        const record = surface();
        const view = mount(ContextMenu, { attachTo: document.body });

        record.dispatchEvent(new MouseEvent("contextmenu", { bubbles: true, cancelable: true }));
        await flushPromises();

        expect(view.find("[data-context-unavailable]").exists()).toBe(true);
        view.unmount();
    });
});
