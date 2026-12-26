// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { nextTick } from "vue";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", async (load) => ({ ...(await load<object>()), router: { visit } }));
vi.mock("@generated/routes/chats", () => ({
    index: { url: () => "/chats" },
    show: { url: (key: string) => `/chats/${key}` },
}));

const { default: FloatChatButton } = await import("./FloatChatButton.vue");
const { useOpenChats } = await import("../../composables/useOpenChats");
const { isOpen, open, close } = useOpenChats();

afterEach(() => {
    close("a");
    visit.mockClear();
    window.history.replaceState(null, "", "/");
});

it("opens the chat in a window and leaves its own page, where the window would not show", async () => {
    window.history.replaceState(null, "", "/chats/a");

    const button = mount(FloatChatButton, { props: { chatKey: "a" } });

    expect(button.get("[data-float-chat]").attributes("aria-label")).toBe("Undock");

    await button.get("[data-float-chat]").trigger("click");

    expect(isOpen("a")).toBe(true);
    expect(visit).toHaveBeenCalledExactlyOnceWith("/chats");
});

it("closes the window and stays on the page when the chat floats already", async () => {
    open("a");
    const button = mount(FloatChatButton, { props: { chatKey: "a" } });

    expect(button.get("[data-float-chat]").attributes("aria-label")).toBe("Dock");

    await button.get("[data-float-chat]").trigger("click");
    await nextTick();

    expect(isOpen("a")).toBe(false);
    expect(visit).not.toHaveBeenCalled();
});
