// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

const reload = vi.fn();
const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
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
    isDownload: false,
    isDangerous: true,
    disabledReason: null,
    key: "/projects/p1",
};

function replyTo(data: { menuTarget: string; menuOpening: string }, opening = data.menuOpening) {
    return {
        opening,
        key: "record",
        subject: "project:p1",
        status: "ready",
        menu: {
            key: "record",
            subject: "project:p1",
            forms: [],
            groups: [
                {
                    key: "delete",
                    items: [
                        {
                            key: "/projects/p1",
                            label: "Delete",
                            icon: null,
                            action: { type: "page", page: DELETE },
                            items: [],
                            disabledReason: null,
                            dangerous: true,
                            shortcut: null,
                        },
                    ],
                },
            ],
        },
    };
}

function openOnItem(): ReturnType<typeof mount> {
    reload.mockImplementation(
        (options: {
            data: { menuTarget: string; menuOpening: string };
            onSuccess: (page: { props: Record<string, unknown> }) => void;
        }) => {
            options.onSuccess({ props: { menuReply: replyTo(options.data) } });
        },
    );
    const view = mount(
        {
            components: { ContextMenu, PageActionHost },
            template:
                '<div><div data-context-menu="record/project:p1" id="item">Item</div><PageActionHost><ContextMenu /></PageActionHost></div>',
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
            expect.objectContaining({
                only: ["menuReply"],
                data: expect.objectContaining({ menuTarget: "record/project:p1" }),
            }),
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
