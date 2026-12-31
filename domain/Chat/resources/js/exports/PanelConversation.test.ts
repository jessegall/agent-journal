// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h, reactive } from "vue";
import { useOpenChats } from "../composables/useOpenChats";

const focusMessageBox = vi.fn();
const page = reactive<{ props: { openConversations?: Record<string, object | null> } }>({ props: {} });

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page, router: {} }));
vi.mock("./ChatConversation.vue", () => ({
    default: defineComponent({
        setup(_props, { expose }) {
            expose({ focusMessageBox });

            return () => h("a", { "data-conversation": "" });
        },
    }),
}));

const { default: PanelConversation } = await import("./PanelConversation.vue");

const { panelKey } = useOpenChats();
const whole = { conversation: { key: "a" }, entries: { items: [] } };

beforeEach(() => {
    focusMessageBox.mockClear();
    page.props = {};
});

it("has the tab read its chat while it stands, and lets it go after", () => {
    const shown = mount(PanelConversation, { props: { chatKey: "a", focusRequest: 0 } });

    expect(panelKey.value).toBe("a");

    shown.unmount();

    expect(panelKey.value).toBeNull();
});

it("puts the cursor in the box once the conversation is there, for each request once", async () => {
    const shown = mount(PanelConversation, { props: { chatKey: "a", focusRequest: 1 } });

    expect(shown.find("[data-conversation]").exists()).toBe(false);
    expect(focusMessageBox).not.toHaveBeenCalled();

    page.props = { openConversations: { a: whole } };
    await flushPromises();
    page.props = { openConversations: { a: { ...whole } } };
    await flushPromises();

    expect(focusMessageBox).toHaveBeenCalledOnce();

    await shown.setProps({ focusRequest: 2 });
    await flushPromises();

    expect(focusMessageBox).toHaveBeenCalledTimes(2);
});

it("offers another way once the chat can no longer be read", () => {
    page.props = { openConversations: { a: null } };

    const shown = mount(PanelConversation, {
        props: { chatKey: "a", focusRequest: 0 },
        slots: { gone: "<button data-gone />" },
    });

    expect(shown.find("[data-gone]").exists()).toBe(true);
});
