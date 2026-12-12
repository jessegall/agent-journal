// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { reactive } from "vue";

const submit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { visit: vi.fn(), reload: vi.fn(), post: vi.fn() },
    useForm: (data: Record<string, unknown>) => reactive({ ...data, errors: {}, processing: false, submit }),
}));

const { default: Chat } = await import("./Chat.vue");
const { default: ChatComposer } = await import("../../components/form/ChatComposer.vue");
const { default: ChatPageLayout } = await import("../../layouts/ChatPageLayout.vue");

const layout = {
    title: "Talk",
    tabs: [],
    currentKey: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    firstUnreadKey: null,
    tabsLabel: "Open chats",
    listLabel: "All chats",
    listHref: "/chats",
    emptyText: "No messages yet",
    composerPlaceholder: "Write a message",
    sendLabel: "Send",
    panels: [],
    closePanelLabel: "Close the panel",
    inspectorLabel: "Inspector",
    inputLabel: "Input",
    outputLabel: "Output",
    noOutputText: "No output yet.",
    markWhenLabel: "When",
    markSegmentsLabel: "Each part and how long it ran",
    reactions: ["👍"],
    widthLabel: "Width of the chat",
    openPanelKey: null,
    closePanelHref: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA",
    newChatLabel: "New chat",
    newChatHref: "/chats/new",
};

it("empties the composer as the message leaves", async () => {
    const page = shallowMount(Chat, {
        props: { layout, entries: [] },
        global: { stubs: { ChatPageLayout: { template: "<div><slot /></div>" } } },
    });
    const composer = page.findComponent(ChatComposer);

    await composer.vm.$emit("update:modelValue", "Hello");
    await composer.vm.$emit("send");

    expect(submit).toHaveBeenCalledTimes(1);
    expect(page.findComponent(ChatComposer).props("modelValue")).toBe("");
    expect(ChatPageLayout).toBeDefined();
});
