// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import { useConversationHost, type ConversationHost } from "../../conversationHost";

const focusMessageBox = vi.fn();
let host: ConversationHost;

vi.mock("../../exports/ChatConversation.vue", () => ({
    default: defineComponent({
        setup(_props, { expose }) {
            host = useConversationHost();
            expose({ focusMessageBox });

            return () => h("a", { "data-conversation": "" });
        },
    }),
}));
vi.mock("./OpenChatControls.vue", () => ({ default: { template: "<button data-minimise />" } }));

const { default: OpenChatWindow } = await import("./OpenChatWindow.vue");

const props = {
    chatKey: "a",
    chat: null,
    conversation: null,
    position: { left: 0, top: 0, width: 400, height: 520 },
    order: 1,
    isInFront: true,
    isOnPhone: false,
    takesFocus: true,
};

beforeEach(() => focusMessageBox.mockClear());

it("stands in its place before it is read, and then takes the focus once", async () => {
    const shown = mount(OpenChatWindow, { props });

    expect(shown.find("[data-floating-window]").exists()).toBe(true);
    expect(shown.find("[data-conversation]").exists()).toBe(false);

    await shown.setProps({ conversation: {} as never });
    await flushPromises();

    expect(focusMessageBox).toHaveBeenCalledOnce();
    expect(shown.emitted("focused")).toHaveLength(1);
});

it("names the values of its own chat, and answers only for what it holds", () => {
    const shown = mount(OpenChatWindow, { props: { ...props, conversation: {} as never } });

    expect(host.isWindow).toBe(true);
    expect(host.nameOf("entries")).toBe("openConversations.a.entries");
    expect(host.holds(shown.get("[data-conversation]").element)).toBe(true);
    expect(host.holds(document.createElement("a"))).toBe(false);
});

it("is a sheet on a phone, which a press beside it minimises", async () => {
    const shown = mount(OpenChatWindow, { props: { ...props, isOnPhone: true, conversation: {} as never } });

    await flushPromises();
    expect(shown.find("[data-floating-window]").exists()).toBe(false);
    expect(focusMessageBox).not.toHaveBeenCalled();

    await shown.get("[data-scrim]").trigger("click");
    expect(shown.emitted("minimise")).toHaveLength(1);
});
