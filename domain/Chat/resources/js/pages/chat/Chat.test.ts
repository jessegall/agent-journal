// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { ChatEntryData } from "@generated/types/chat";

const submit = vi.fn();
const visit = vi.fn();
const post = vi.fn();
const optimistic = vi.fn((change: () => unknown) => ({ post, change }));

vi.mock("@inertiajs/vue3", () => ({
    router: { visit, reload: vi.fn(), post, optimistic },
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

it("says at once that the turn stops, before the server answers", async () => {
    const agentBar = {
        isWorking: true,
        stop: { url: "/actions/StopDriverRunCommand/r1", label: "Stop", isRequested: false },
    };
    const page = shallowMount(Chat, {
        props: { layout, entries: [], agentBar: agentBar as never },
        global: { stubs: { ChatPageLayout: { template: "<div><slot /></div>" } } },
    });

    await page.findComponent(ChatComposer).vm.$emit("stop");

    expect(optimistic.mock.calls[0][0]()).toEqual({
        agentBar: { ...agentBar, stop: { ...agentBar.stop, isRequested: true } },
    });
    expect(post.mock.calls[0][0]).toBe("/actions/StopDriverRunCommand/r1");
});
