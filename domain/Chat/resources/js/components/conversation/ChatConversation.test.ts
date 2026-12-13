// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { ChatEntryData, ChatEntryListData } from "@generated/types/chat";

const submit = vi.fn();
const visit = vi.fn();
const post = vi.fn();
const optimistic = vi.fn((change: () => unknown) => ({ post, change }));

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    InfiniteScroll: { name: "InfiniteScroll", template: "<div><slot /></div>" },
    Link: { template: "<a><slot /></a>" },
    router: { visit, reload, post, optimistic, on: () => () => undefined },
    useForm: (data: Record<string, unknown>) => reactive({ ...data, errors: {}, processing: false, submit }),
}));

const { default: ChatConversation } = await import("./ChatConversation.vue");
const { default: ChatComposer } = await import("../form/ChatComposer.vue");
const { default: RecordCard } = await import("@components/display/RecordCard.vue");

const conversation = {
    key: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    title: "Talk",
    firstUnreadKey: null,
    panels: [],
    reactions: ["👍"],
    messageControls: [],
    emptyText: "No messages yet",
    composerPlaceholder: "Write a message",
    sendLabel: "Send",
    markWhenLabel: "When",
    markSegmentsLabel: "Each part and how long it ran",
};

function list(items: ChatEntryData[] = []): ChatEntryListData {
    return { chatKey: conversation.key, items, previousPosition: null, isAtEnd: true };
}

function entry(id: string, type: ChatEntryData["type"], given: Partial<ChatEntryData> = {}): ChatEntryData {
    const base = { id, type, position: id, replyTo: null, card: null, at: "2026-12-12T10:00:00Z", text: id };

    return { ...base, ...given } as ChatEntryData;
}

const global = { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false, ChatTurn: false, SwitchCase: false } };

it("empties the composer as the message leaves", async () => {
    const page = shallowMount(ChatConversation, {
        props: { conversation, entries: list() },
    });
    const composer = page.findComponent(ChatComposer);

    await composer.vm.$emit("update:modelValue", "Hello");
    await composer.vm.$emit("send");

    expect(submit).toHaveBeenCalledTimes(1);
    expect(page.findComponent(ChatComposer).props("modelValue")).toBe("");
});

it("marks the chat read as it opens and once for each new message, never for a mark", async () => {
    visit.mockClear();
    const page = shallowMount(ChatConversation, {
        props: { conversation, entries: list() },
    });

    await page.setProps({ entries: list([entry("a1", "message")]) });
    await page.setProps({ entries: list([entry("a1", "message"), entry("b1", "mark")]) });

    expect(visit).toHaveBeenCalledTimes(2);
});

it("says at once that the turn stops, before the server answers", async () => {
    const agentBar = {
        isWorking: true,
        stop: { url: "/actions/StopDriverRunCommand/r1", label: "Stop", isRequested: false },
    };
    const page = shallowMount(ChatConversation, {
        props: { conversation, entries: list(), agentBar: agentBar as never },
    });

    await page.findComponent(ChatComposer).vm.$emit("stop");

    expect(optimistic.mock.calls[0][0]()).toEqual({
        agentBar: { ...agentBar, stop: { ...agentBar.stop, isRequested: true } },
    });
    expect(post.mock.calls[0][0]).toBe("/actions/StopDriverRunCommand/r1");
});

it("draws the card of a record and reads its place in the chat again once the card changed the record", async () => {
    const card = { label: "Question 7", title: "Which database?" } as ChatEntryData["card"];
    const page = shallowMount(ChatConversation, {
        props: { conversation, entries: list([entry("a1", "card", { card })]) },
        global,
    });

    const shown = page.findComponent(RecordCard);
    expect(shown.props("card")).toEqual(card);
    await shown.vm.$emit("changed");

    expect(reload).toHaveBeenCalledWith(expect.objectContaining({ only: ["entries"], data: { entries: "around:a1" } }));
});
