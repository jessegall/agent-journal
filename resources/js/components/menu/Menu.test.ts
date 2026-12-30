// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, ref } from "vue";

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ props: {} }), Link: { template: "<a><slot /></a>" } }));

const { default: Menu } = await import("@components/menu/Menu.vue");
const { default: MenuItem } = await import("@components/menu/MenuItem.vue");
const { default: MenuSeparator } = await import("@components/menu/MenuSeparator.vue");

function menu() {
    return mount(Menu, {
        attachTo: document.body,
        props: { label: "Actions for build board 7" },
        slots: {
            default: () => [
                h(MenuItem, () => "Start board"),
                h(MenuSeparator),
                h(MenuItem, { disabled: true }, () => "Pause board"),
                h(MenuItem, { href: "/boards?board=12" }, () => "Open board"),
                h(MenuItem, { checked: true }, () => "Wide"),
            ],
        },
    });
}

afterEach(() => {
    vi.useRealTimers();
    document.body.innerHTML = "";
});

describe("Menu", () => {
    it("names its button and its menu by the label and opens on the first enabled item", async () => {
        const view = menu();
        const button = view.get('button[aria-haspopup="menu"]');

        expect(button.attributes("aria-label")).toBe("Actions for build board 7");
        expect(button.attributes("aria-expanded")).toBe("false");
        expect(view.get('[role="menu"]').attributes("aria-label")).toBe("Actions for build board 7");

        await button.trigger("click");

        expect(button.attributes("aria-expanded")).toBe("true");
        expect(document.activeElement?.textContent).toBe("Start board");
    });

    it("moves between the enabled items with Down and Up, wraps, and jumps with Home and End", async () => {
        const view = menu();
        await view.get('button[aria-haspopup="menu"]').trigger("click");
        const panel = view.get('[role="menu"]');

        await panel.trigger("keydown", { key: "ArrowDown" });
        expect(document.activeElement?.textContent).toBe("Open board");

        await panel.trigger("keydown", { key: "ArrowDown" });
        await panel.trigger("keydown", { key: "ArrowDown" });
        expect(document.activeElement?.textContent).toBe("Start board");

        await panel.trigger("keydown", { key: "ArrowUp" });
        expect(document.activeElement?.textContent).toBe("Wide");

        await panel.trigger("keydown", { key: "Home" });
        expect(document.activeElement?.textContent).toBe("Start board");

        await panel.trigger("keydown", { key: "End" });
        expect(document.activeElement?.textContent).toBe("Wide");
    });

    it("moves to the next enabled item that starts with the letters typed", async () => {
        const view = menu();
        await view.get('button[aria-haspopup="menu"]').trigger("click");
        const panel = view.get('[role="menu"]');
        vi.useFakeTimers();

        await panel.trigger("keydown", { key: "o" });
        expect(document.activeElement?.textContent).toBe("Open board");

        await panel.trigger("keydown", { key: "p" });
        expect(document.activeElement?.textContent).toBe("Open board");

        await vi.advanceTimersByTimeAsync(600);
        await panel.trigger("keydown", { key: "w" });
        expect(document.activeElement?.textContent).toBe("Wide");
    });

    it("opens on the last item with Up on its button", async () => {
        const view = menu();
        await view.get('button[aria-haspopup="menu"]').trigger("keydown", { key: "ArrowUp" });
        await new Promise((resolve) => setTimeout(resolve));

        expect(document.activeElement?.textContent).toBe("Wide");
    });

    it("closes with Escape and gives the focus back to its button", async () => {
        const view = menu();
        const button = view.get('button[aria-haspopup="menu"]');
        await button.trigger("click");

        await view.get('[role="menu"]').trigger("keydown", { key: "Escape" });

        expect(button.attributes("aria-expanded")).toBe("false");
        expect(document.activeElement).toBe(button.element);
    });

    it("closes with Tab without taking the focus from where Tab sends it", async () => {
        const view = menu();
        const button = view.get('button[aria-haspopup="menu"]');
        await button.trigger("click");

        await view.get('[role="menu"]').trigger("keydown", { key: "Tab" });

        expect(button.attributes("aria-expanded")).toBe("false");
    });

    it("closes when an item is chosen and returns the focus to its button", async () => {
        const view = menu();
        const button = view.get('button[aria-haspopup="menu"]');
        await button.trigger("click");

        await view.findAll('[role="menuitem"]')[0].trigger("click");

        expect(button.attributes("aria-expanded")).toBe("false");
        expect(document.activeElement).toBe(button.element);
    });

    it("closes the menu of a setting line once a value is chosen, and leaves the menu around the line open", async () => {
        const view = mount(Menu, {
            attachTo: document.body,
            props: { label: "Agent" },
            slots: {
                default: () => [
                    h(MenuItem, () => "Rename"),
                    h("div", { "data-setting-line": "" }, [
                        h(Menu, { label: "Model" }, () => h(MenuItem, { radio: true, checked: false }, () => "Opus")),
                    ]),
                ],
            },
        });
        const around = view.get('button[aria-label="Agent"]');
        const line = view.get('button[aria-label="Model"]');

        await around.trigger("click");
        await line.trigger("click");
        await view.get('[role="menuitemradio"]').trigger("click");

        expect(line.attributes("aria-expanded")).toBe("false");
        expect(around.attributes("aria-expanded")).toBe("true");
    });

    it("closes when a chosen item sends the focus elsewhere and leaves it there, as Reply does with the composer", async () => {
        const composer = document.createElement("textarea");
        document.body.append(composer);
        const view = mount(Menu, {
            attachTo: document.body,
            props: { label: "Actions for message 3" },
            slots: { default: () => [h(MenuItem, { onClick: () => composer.focus() }, () => "Reply")] },
        });
        const button = view.get('button[aria-haspopup="menu"]');
        await button.trigger("click");

        await view.get('[role="menuitem"]').trigger("click");

        expect(button.attributes("aria-expanded")).toBe("false");
        expect(document.activeElement).toBe(composer);
    });

    it("marks a ticked item menuitemcheckbox with aria-checked", async () => {
        const view = menu();

        const ticked = view.get('[role="menuitemcheckbox"]');

        expect(ticked.attributes("aria-checked")).toBe("true");
    });

    it("opens above its button with a header over the items, and builds nothing until it opens when asked", async () => {
        const view = mount(Menu, {
            attachTo: document.body,
            props: { label: "Account", side: "above", keepsMounted: false },
            slots: { default: () => h(MenuItem, () => "Sign out"), header: () => h("p", { "data-header": "" }, "Sam") },
        });
        const button = view.get('button[aria-haspopup="menu"]');
        button.element.getBoundingClientRect = () => new DOMRect(20, 300, 40, 20);
        expect(view.find('[role="menu"]').exists()).toBe(false);

        await button.trigger("click");
        await new Promise((resolve) => setTimeout(resolve));

        const panel = view.get("[data-popover-panel]").element as HTMLElement;
        expect(panel.querySelector("[data-header]")?.nextElementSibling?.getAttribute("role")).toBe("menu");
        expect(panel.style.bottom).not.toBe("");
        expect(panel.style.top).toBe("");
    });

    it("opens at a point for a right click and gives the focus back to what opened it", async () => {
        const invoker = document.createElement("button");
        document.body.append(invoker);
        const view = mount(Menu, {
            attachTo: document.body,
            props: { label: "Actions", external: true },
            slots: { default: () => h(MenuItem, () => "Start board") },
        });

        view.vm.openAtPoint(30, 40, invoker);
        await new Promise((resolve) => setTimeout(resolve));

        expect(view.find('button[aria-haspopup="menu"]').exists()).toBe(false);
        expect(document.activeElement?.textContent).toBe("Start board");

        await view.get('[role="menu"]').trigger("keydown", { key: "Escape" });

        expect(document.activeElement).toBe(invoker);
    });

    it("gives the focus to the first item once the items of an open menu come in", async () => {
        const isRead = ref(false);
        const view = mount(
            defineComponent({
                setup(_, { expose }) {
                    const inner = ref<InstanceType<typeof Menu> | null>(null);
                    const Late = defineComponent(
                        () => () => (isRead.value ? h("button", { role: "menuitem" }, "Reply") : h("p", "Loading")),
                    );

                    expose({ open: () => inner.value?.openAtPoint(0, 0, document.body) });

                    return () =>
                        h(Menu, { ref: inner, label: "Menu", external: true, keepsOpenWithoutItems: true }, () =>
                            h(Late),
                        );
                },
            }),
            { attachTo: document.body },
        );

        (view.vm as unknown as { open: () => void }).open();
        await flushPromises();
        isRead.value = true;
        await flushPromises();
        await vi.waitFor(() => expect(document.activeElement?.textContent).toBe("Reply"));
        view.unmount();
    });

    it("closes when the focus leaves it", async () => {
        const view = menu();
        const button = view.get('button[aria-haspopup="menu"]');
        await button.trigger("click");
        await new Promise((resolve) => setTimeout(resolve));

        await view.get('[role="menu"]').trigger("focusout", { relatedTarget: document.body });

        expect(button.attributes("aria-expanded")).toBe("false");
    });
});
