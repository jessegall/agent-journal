// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

const reload = vi.fn();
const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    router: { reload, visit },
}));

const { default: ContextMenu } = await import("./ContextMenu.vue");

const DELETE = {
    label: "Delete",
    icon: null,
    href: "/projects/p1",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "delete" as const,
    confirm: "Delete this project?",
};

function openOnItem(): ReturnType<typeof mount> {
    reload.mockImplementation((options: { onSuccess: (page: { props: Record<string, unknown> }) => void }) => {
        options.onSuccess({ props: { recordActions: [DELETE] } });
    });
    const view = mount(
        {
            components: { ContextMenu },
            template: '<div><div data-context-menu="p1" id="item">Item</div><ContextMenu /></div>',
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

    it("asks an action's question before it visits the action's address with its method", async () => {
        openOnItem();
        await flushPromises();
        const item = [...document.querySelectorAll<HTMLElement>('[role="menuitem"]')].find((found) =>
            found.textContent?.includes("Delete"),
        );
        item?.click();
        await flushPromises();

        expect(document.querySelector("[data-context-question]")?.textContent).toBe("Delete this project?");
        expect(visit).not.toHaveBeenCalled();

        const confirm = [...document.querySelectorAll<HTMLElement>('[role="menuitem"]')].find(
            (found) => found.textContent?.trim() === "Delete",
        );
        confirm?.click();
        await flushPromises();

        expect(visit).toHaveBeenCalledWith("/projects/p1", { method: "delete" });
    });
});
