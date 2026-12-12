// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { ChatEntryData } from "@generated/types/chat";

const submit = vi.fn();
const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { visit, reload: vi.fn(), post: vi.fn() },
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

it("marks the chat read as it opens and once for each new message, never for a mark", async () => {
    visit.mockClear();
    const entry = (id: string, type: "message" | "mark") =>
        ({ id, type, replyTo: null, at: "2026-12-12T10:00:00Z" }) as unknown as ChatEntryData;
    const page = shallowMount(Chat, {
        props: { layout, entries: [] as ChatEntryData[] },
        global: { stubs: { ChatPageLayout: true } },
    });

    await page.setProps({ entries: [entry("m1", "message")] });
    await page.setProps({ entries: [entry("m1", "message"), entry("k1", "mark")] });

    expect(visit).toHaveBeenCalledTimes(2);
});
