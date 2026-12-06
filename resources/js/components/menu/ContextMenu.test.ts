// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { RequestOptions } from "@shared/testing/inertiaForms";

const visit = vi.fn();
const read = vi.fn();

vi.mock("@inertiajs/vue3", async () => {
    const { standInForm, standInHttp } = await import("@shared/testing/inertiaForms");

    return {
        useForm: standInForm([]),
        useHttp: standInHttp((url: string, data: unknown, options: RequestOptions) => read(url, data, options)),
        Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
        router: { visit: (...args: unknown[]) => visit(...args), on: () => () => undefined },
        usePage: () => ({ props: {} }),
    };
});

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
    read.mockReset();
});

describe("ContextMenu", () => {
    it("opens on a right click on a record surface, reads its menu and sends the chosen action", async () => {
        read.mockResolvedValue({ menu });
        const record = surface();
        const view = mount(ContextMenu, { attachTo: document.body });
        const event = new MouseEvent("contextmenu", { bubbles: true, cancelable: true, clientX: 10, clientY: 20 });

        record.querySelector("[data-title]")!.dispatchEvent(event);
        await flushPromises();

        expect(event.defaultPrevented).toBe(true);
        expect(read.mock.calls[0][1]).toEqual({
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
        expect(read).not.toHaveBeenCalled();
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
        expect(read).not.toHaveBeenCalled();
        view.unmount();
    });

    it("shows shimmering item lines while the menu is read", async () => {
        read.mockReturnValue(new Promise(() => undefined));
        const record = surface();
        const view = mount(ContextMenu, { attachTo: document.body });

        record.dispatchEvent(new MouseEvent("contextmenu", { bubbles: true, cancelable: true }));
        await flushPromises();

        expect(view.find("[data-menu-skeleton]").exists()).toBe(true);
        view.unmount();
    });

    it("says there are no actions when the record's menu is unavailable", async () => {
        read.mockImplementation(async (_url: string, _data: unknown, options: RequestOptions) => {
            options.onHttpException?.({ status: 404 });
            throw new Error("refused");
        });
        const record = surface();
        const view = mount(ContextMenu, { attachTo: document.body });

        record.dispatchEvent(new MouseEvent("contextmenu", { bubbles: true, cancelable: true }));
        await flushPromises();

        expect(view.find("[data-context-unavailable]").exists()).toBe(true);
        view.unmount();
    });
});
