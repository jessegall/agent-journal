// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, reactive } from "vue";
import { shell } from "@shared/testing/shellTesting";

type ReloadOptions = { data: { menuTarget: string; menuOpening: string; menuPage?: string }; onFinish: () => void };

const page = reactive<{ props: Record<string, unknown> }>({ props: {} });
const reloads: ReloadOptions[] = [];
const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => page,
    useProp: () => ({ value: { value: null } }),
    router: {
        reload: (options: ReloadOptions) => reloads.push(options),
        visit: (...visited: unknown[]) => visit(...visited),
        on: () => () => undefined,
    },
}));

const { default: ContextMenu } = await import("./ContextMenu.vue");
const { default: ItemMenuButton } = await import("@components/list/ItemMenuButton.vue");
const { default: PageActionHost } = await import("@components/dialog/PageActionHost.vue");
const { provideMenuHost } = await import("@shared/useContextMenu");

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

/** The reply of the server to one reload, for the key and subject the reload asked about. */
function replyTo(sent: ReloadOptions, label = "Delete") {
    const key = sent.data.menuTarget.split("/")[0] ?? "";
    const subject = decodeURIComponent(sent.data.menuTarget.split("/")[1] ?? "");
    const item = {
        key: label,
        label,
        icon: null,
        action: { type: "page", page: { ...DELETE, label } },
        items: [],
        disabledReason: null,
        dangerous: true,
        shortcut: null,
    };

    return {
        opening: sent.data.menuOpening,
        key,
        subject,
        status: "ready",
        menu: { key, subject, forms: [], groups: [{ key: "delete", items: [item] }] },
    };
}

/** The reply of the server to the read of a text field's menu: Select all. */
function textReplyTo(sent: ReloadOptions) {
    const item = {
        key: "select-all",
        label: "Select all",
        icon: null,
        action: { type: "text-edit", edit: "select-all" },
        items: [],
        disabledReason: null,
        dangerous: false,
        shortcut: null,
    };

    return {
        opening: sent.data.menuOpening,
        key: "text",
        subject: "field",
        status: "ready",
        menu: { key: "text", subject: "field", forms: [], groups: [{ key: "clipboard", items: [item] }] },
    };
}

/** Sends the reply to a reload, as the server's answer arriving. */
async function answer(sent: ReloadOptions | undefined, reply: unknown): Promise<void> {
    page.props = { ...page.props, menuReply: reply };
    sent?.onFinish();
    await flushPromises();
}

const Shell = defineComponent({
    setup: () => {
        provideMenuHost();

        return () =>
            h(PageActionHost, null, {
                default: () => [
                    h("div", { "data-context-menu": "record/project:p1", id: "first", tabindex: 0 }, [
                        h("span", "Atlas"),
                    ]),
                    h("div", { "data-context-menu": "record/project:p2", id: "second" }, [h("span", "Borealis")]),
                    h("button", { id: "plain" }, "Plain"),
                    h("input", { id: "field", value: "Atlas notes" }),
                    h(ItemMenuButton, { mark: "record/project:p1", subject: "this project", title: "Atlas" }),
                    h(ContextMenu),
                ],
            });
    },
});

const drawn: ReturnType<typeof mount>[] = [];

/** The shell with its menu and four elements: two marked records, an unmarked button and a text field. */
function drawShell(): ReturnType<typeof mount> {
    const view = mount(Shell, { attachTo: document.body });
    drawn.push(view);

    return view;
}

function rightClick(id: string, shiftKey = false): MouseEvent {
    const event = new MouseEvent("contextmenu", { bubbles: true, cancelable: true, shiftKey });
    document.querySelector(`#${id} span, #${id}`)?.dispatchEvent(event);

    return event;
}

beforeEach(() => {
    page.props = { shell };
    reloads.length = 0;
});

afterEach(() => {
    drawn.splice(0).forEach((view) => view.unmount());
    document.body.innerHTML = "";
    visit.mockReset();
});

describe("ContextMenu", () => {
    it("reads the menu of the marked record a right click falls in, with the page's menu below it", async () => {
        drawShell();
        const event = rightClick("first");
        await answer(reloads[0], replyTo(reloads[0]!));

        expect(event.defaultPrevented).toBe(true);
        expect(reloads[0]?.data.menuTarget).toBe("record/project%3Ap1");
        expect(reloads[0]?.data.menuPage).toBe(window.location.pathname);
        expect(document.body.textContent).toContain("Delete");
    });

    it("opens the page's menu in place of the browser's where nothing is marked, also with Shift held", async () => {
        drawShell();
        const event = rightClick("plain", true);
        await answer(reloads[0], replyTo(reloads[0]!, "Search"));

        expect(event.defaultPrevented).toBe(true);
        expect(reloads[0]?.data.menuTarget).toBe(`page/${encodeURIComponent(window.location.pathname)}`);
        expect(reloads[0]?.data.menuPage).toBeUndefined();
        expect(document.body.textContent).toContain("Search");
    });

    it("offers a text field's own menu, whose Select all selects the field's text", async () => {
        drawShell();
        const field = document.querySelector<HTMLInputElement>("#field")!;
        const event = new MouseEvent("contextmenu", { bubbles: true, cancelable: true });

        field.dispatchEvent(event);
        await answer(reloads[0], textReplyTo(reloads[0]!));

        expect(event.defaultPrevented).toBe(true);
        expect(reloads[0]?.data.menuTarget).toBe("text/field");

        const item = [...document.querySelectorAll<HTMLElement>('[role="menuitem"]')].find((found) =>
            found.textContent?.includes("Select all"),
        );
        item?.click();
        await flushPromises();

        expect(field.selectionStart).toBe(0);
        expect(field.selectionEnd).toBe(field.value.length);
    });

    it("drops the late reply of a record opened before, from A to B and back to A", async () => {
        drawShell();
        rightClick("first");
        rightClick("second");
        rightClick("first");
        await answer(reloads[0], replyTo(reloads[0]!, "Stale"));
        await answer(reloads[1], replyTo(reloads[1]!, "Second"));

        expect(document.body.textContent).not.toContain("Stale");
        expect(document.body.textContent).not.toContain("Second");

        await answer(reloads[2], replyTo(reloads[2]!, "Fresh"));

        expect(document.body.textContent).toContain("Fresh");
    });

    it("opens on five shimmering rows while it reads its items, then shows the items in their place", async () => {
        drawShell();
        rightClick("first");
        await nextTick();

        expect(document.querySelectorAll("[data-menu-loading-row]")).toHaveLength(3);
        expect(document.querySelector("[data-menu-loading]")?.getAttribute("aria-label")).toBe(shell.menu.loading);

        await answer(reloads[0], replyTo(reloads[0]!));

        expect(document.querySelector("[data-menu-loading]")).toBeNull();
        expect(document.body.textContent).toContain("Delete");
    });

    it("shows a failed read with Retry, which reads again", async () => {
        drawShell();
        rightClick("first");
        await answer(reloads[0], undefined);

        expect(document.querySelector("[data-menu-notice]")?.textContent).toBe(shell.menu.failed);

        document.querySelector<HTMLElement>("[data-menu-retry]")?.click();
        await answer(reloads[1], replyTo(reloads[1]!));

        expect(reloads).toHaveLength(2);
        expect(document.body.textContent).toContain("Delete");
    });

    it("opens on the focused record with the Menu key and gives focus back to it on Escape", async () => {
        drawShell();
        const first = document.getElementById("first")!;
        first.focus();
        document.dispatchEvent(new KeyboardEvent("keydown", { key: "ContextMenu", bubbles: true, cancelable: true }));
        await answer(reloads[0], replyTo(reloads[0]!));

        document.activeElement?.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", bubbles: true }));
        await flushPromises();

        expect(document.activeElement).toBe(first);
    });

    it("asks to confirm an action in the page's dialog before it runs", async () => {
        drawShell();
        rightClick("first");
        await answer(reloads[0], replyTo(reloads[0]!));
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

    it("lists the same items in a sheet on a phone", async () => {
        vi.stubGlobal("matchMedia", () => ({ matches: true }));
        drawShell();
        rightClick("first");
        await answer(reloads[0], replyTo(reloads[0]!));

        expect(document.querySelector('[role="dialog"]')?.textContent).toContain("Delete");
        vi.unstubAllGlobals();
    });

    it("puts the name of the record above the sheet its dots open", async () => {
        vi.stubGlobal("matchMedia", () => ({ matches: true }));
        const view = drawShell();
        await view.get("[data-item-menu]").trigger("click");
        await answer(reloads[0], replyTo(reloads[0]!));

        expect(document.querySelector('[role="dialog"] header')?.textContent?.trim()).toBe("Atlas");
        vi.unstubAllGlobals();
    });

    it("replaces the list with an item's choices in a sheet, and goes back", async () => {
        vi.stubGlobal("matchMedia", () => ({ matches: true }));
        drawShell();
        rightClick("first");
        const reply = replyTo(reloads[0]!);
        const child = reply.menu.groups[0]!.items[0]!;
        const react = { ...child, key: "react", label: "React", action: null, items: [{ ...child, label: "Heart" }] };
        await answer(reloads[0], { ...reply, menu: { ...reply.menu, groups: [{ key: "message", items: [react] }] } });

        document.querySelector<HTMLElement>("[data-menu-drill]")?.click();
        await flushPromises();

        expect(document.querySelector('[role="dialog"]')?.textContent).toContain("Heart");

        document.querySelector<HTMLElement>("[data-menu-back]")?.click();
        await flushPromises();

        expect(document.querySelector("[data-menu-drill]")).not.toBeNull();
        vi.unstubAllGlobals();
    });
});
