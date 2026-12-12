// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

const reload = vi.fn();
const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    router: { reload, visit, on: () => () => undefined },
}));

const { default: ContextMenu } = await import("./ContextMenu.vue");
const { default: PageActionHost } = await import("@components/dialog/PageActionHost.vue");

const DELETE = {
    label: "Delete",
    icon: null,
    href: "/projects/p1",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "post" as const,
    confirm: "Delete this project?",
};

function openOnItem(): ReturnType<typeof mount> {
    reload.mockImplementation((options: { onSuccess: (page: { props: Record<string, unknown> }) => void }) => {
        options.onSuccess({ props: { recordActions: { primaryActions: [], actions: [DELETE], forms: [] } } });
    });
    const view = mount(
        {
            components: { ContextMenu, PageActionHost },
            template:
                '<div><div data-context-menu="p1" id="item">Item</div><PageActionHost><ContextMenu /></PageActionHost></div>',
        },
        { attachTo: document.body },
    );
    document.getElementById("item")?.dispatchEvent(new MouseEvent("contextmenu", { bubbles: true, cancelable: true }));

    return view;
}

afterEach(() => {
    document.body.innerHTML = "";
    reload.mockReset();
    visit.mockReset();
});

describe("ContextMenu", () => {
    it("reads the record's actions for the item it opened on", async () => {
        openOnItem();
        await flushPromises();

        expect(reload).toHaveBeenCalledWith(
            expect.objectContaining({ only: ["recordActions"], data: { record: "p1" } }),
        );
        expect(document.body.textContent).toContain("Delete");
    });

    it("asks an action's question in the page's dialog before it runs", async () => {
        openOnItem();
        await flushPromises();
        const item = [...document.querySelectorAll<HTMLElement>('[role="menuitem"]')].find((found) =>
            found.textContent?.includes("Delete"),
        );
        item?.click();
        await flushPromises();

        expect(document.querySelector('[role="alertdialog"]')?.textContent).toContain("Delete this project?");
        expect(visit).not.toHaveBeenCalled();

        document.querySelector<HTMLElement>("[data-action-confirm]")?.click();
        await flushPromises();

        expect(visit).toHaveBeenCalledWith("/projects/p1", expect.objectContaining({ method: "post" }));
    });
});
