// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";

const page = reactive<{ props: Record<string, unknown> }>({ props: {} });
const reload = vi.fn();
const visit = vi.fn();

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    router: { reload, visit, on: () => () => undefined },
    usePage: () => page,
}));

const { default: ChatChooser } = await import("./ChatChooser.vue");

function chat(key: string, label: string): object {
    return { key, label, href: `/chats/${key}`, count: 0, isWaiting: false, agent: null };
}

const choices = {
    groups: [{ label: "Open", items: [chat("a", "Garden"), chat("b", "Webshop stock")] }],
    previousKey: "b",
    chatCount: 2,
    newChatHref: "/chats/new",
    listHref: "/chats",
};

function show() {
    return mount(ChatChooser, { attachTo: document.body, global: { stubs: { teleport: true } } });
}

beforeEach(() => {
    vi.clearAllMocks();
    page.props = {};
});

it("reads the chats when it opens, and Enter opens the one the viewer was in last", async () => {
    const chooser = show();

    expect(reload).toHaveBeenCalledExactlyOnceWith(expect.objectContaining({ only: ["chatChoices"], data: {} }));

    page.props = { chatChoices: choices };
    await nextTick();
    await nextTick();
    await chooser.get("[data-find-chat]").trigger("keydown", { key: "Enter" });

    expect(chooser.emitted("open")).toEqual([["b"]]);
    expect(chooser.emitted("close")).toHaveLength(1);
    chooser.unmount();
});

it("starts a new chat with the words typed as its name", async () => {
    page.props = { chatChoices: { ...choices, groups: [] } };

    const chooser = show();

    await chooser.get("[data-find-chat]").setValue("Stock & price");
    page.props = { chatChoices: { ...choices, groups: [] } };
    await nextTick();
    await nextTick();
    await chooser.get("[data-find-chat]").trigger("keydown", { key: "Enter" });

    expect(visit).toHaveBeenCalledExactlyOnceWith("/chats/new?name=Stock%20%26%20price");
    chooser.unmount();
});

it("can be named for another use and leaves the new chat out", async () => {
    page.props = { chatChoices: choices };

    const chooser = mount(ChatChooser, {
        props: { label: "Choose a chat", hasNewChat: false },
        attachTo: document.body,
        global: { stubs: { teleport: true } },
    });

    await nextTick();

    expect(chooser.find("[data-chat-chooser]").exists()).toBe(true);
    expect(document.body.innerHTML).toContain("Choose a chat");
    expect(chooser.findAll('[role="option"]')).toHaveLength(2);
    chooser.unmount();
});

it("leaves out the chats it is told to withhold", async () => {
    page.props = { chatChoices: choices };

    const chooser = mount(ChatChooser, {
        props: { withheldKeys: ["b"] },
        attachTo: document.body,
        global: { stubs: { teleport: true } },
    });

    await nextTick();

    expect(document.body.innerHTML).toContain("Garden");
    expect(document.body.innerHTML).not.toContain("Webshop stock");
    chooser.unmount();
});
