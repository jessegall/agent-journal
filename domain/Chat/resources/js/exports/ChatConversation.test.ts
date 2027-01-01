// @vitest-environment happy-dom
import { config, enableAutoUnmount, shallowMount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";
import { shell } from "@shared/testing/shellTesting";
import type {
    ChatAgentBarData,
    ChatAgentMenuData,
    ChatDockData,
    ChatEntryChangesData,
    ChatEntryListData,
    DockItemData,
    RecordCardData,
} from "@generated/types/chat";
import type { SavedEntry } from "../chatEntries";

const submit = vi.fn();
const focusComposer = vi.fn();
const transformed: (() => unknown)[] = [];
const visit = vi.fn();
const post = vi.fn();

const reload = vi.fn();

vi.mock("@shared/fileStorage", async () => (await import("@shared/testing/memoryFiles")).memoryFiles);
vi.mock("@shared/useViewerEvent", () => ({ useViewerEvent: () => undefined }));

vi.mock("@inertiajs/vue3", () => ({
    InfiniteScroll: { name: "InfiniteScroll", template: "<div><slot /></div>" },
    Link: { template: "<a><slot /></a>" },
    usePage: () => ({ props: { shell } }),
    router: { visit, reload, post, on: () => () => undefined },
    http: { onRequest: () => () => undefined },
    useHttp: (data: Record<string, unknown>) => ({ post: (url: string) => post(url, data, undefined) }),
    useForm: (data: Record<string, unknown>) =>
        reactive({
            ...data,
            errors: {},
            processing: false,
            submit,
            transform(change: () => unknown) {
                transformed.push(change);

                return this;
            },
            post(url: string, options: unknown) {
                this.processing = true;

                return post(url, data, options);
            },
        }),
}));

const { useDialog } = await import("@shared/useDialog");
const { menuHosted } = await import("@shared/testing/pageActionHost");
const { default: ChatConversation } = await import("./ChatConversation.vue");
const { dayTime } = await import("@shared/format");
const { clockTime } = await import("@shared/format");
const { timeLineOf } = await import("../components/conversation/chatTimes");
const { default: ChatComposer } = await import("../components/form/ChatComposer.vue");
const { default: ChatRefusedMessage } = await import("../components/form/ChatRefusedMessage.vue");
const { default: ChatPendingMessage } = await import("../components/list/ChatPendingMessage.vue");
const { default: ChatTurn } = await import("../components/conversation/ChatTurn.vue");
const { default: QuoteOffer } = await import("../components/conversation/QuoteOffer.vue");
const { default: WordsOffers } = await import("../components/conversation/WordsOffers.vue");
const { default: ChatDivider } = await import("../components/conversation/ChatDivider.vue");
const { default: RecordCard } = await import("../components/display/RecordCard.vue");
const { default: CollapsibleRecordCard } = await import("../components/display/CollapsibleRecordCard.vue");
const { default: ChatDock } = await import("../components/dock/ChatDock.vue");

enableAutoUnmount(afterEach);
beforeEach(() => window.localStorage.clear());

const conversation = {
    markDialog: {
        key: "chat.mark",
        recordId: null,
        component: { owner: "Chat", path: "components/dialog/ChatMarkDialog" },
    },
    key: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    title: "Talk",
    reactions: ["👍"],
    messageControls: [],
    changeMessageHref: "/actions/UpdateMessageCommand/chat",
    emptyText: "No messages yet",
    composerPlaceholder: "Write a message",
    sendLabel: "Send",
    mayWrite: true,
    unarchive: null,
};

const agentBar: ChatAgentBarData = {
    restingLabel: "Idle",
    agentActorId: null,
    workingLabel: "Working",
    thinkingLabel: "Thinking",
    waitingLabel: "Waiting",
    waitingFor: null,
    stoppingLabel: "Stopping",
    isOffline: false,
    isStarting: false,
    startLine: null,
    startWait: null,
    location: null,
    branch: null,
    change: null,
    moment: null,
};

/** What the page sends of a chat in which nothing happens, beside its entries. */
const chat = {
    conversation,
    newestEntries: null,
    agentBar,
    agentTurn: { isWorking: false, isThinking: false, stop: null, moment: null },
    agentMenu: null,
    agentUsage: null,
    agentActivity: [],
    agentText: null,
    agentStarts: null,
    connection: null,
    composerTop: [],
    dock: {
        chatKey: conversation.key,
        items: [],
        label: "Docked",
        closeFinished: null,
        overflowCount: 0,
        overflowLabel: "0 more",
    },
    missedReplies: [],
    childStates: [],
};

function list(items: SavedEntry[] = []): ChatEntryListData {
    return {
        chatKey: conversation.key,
        items,
        previousPosition: null,
        isAtEnd: true,
        changeCursor: "first",
        openedAtKey: null,
    };
}

function changes(items: SavedEntry[]): ChatEntryChangesData {
    const keptIds = items.map((item) => item.id);

    return { chatKey: conversation.key, items, keptIds, previousPosition: null, changeCursor: "next" };
}

type EntryOf<Type extends SavedEntry["type"]> = Extract<SavedEntry, { type: Type }>;

function entry<Type extends SavedEntry["type"]>(id: string, type: Type, given: object = {}): EntryOf<Type> {
    const base = { id, type, position: id, at: "2026-12-12T10:00:00Z", text: id };
    const mark = type === "mark" ? { href: null, groupLine: null, search: null } : {};
    const message = type === "message" ? { replyTo: null } : {};

    return { ...base, ...mark, ...message, ...given } as unknown as EntryOf<Type>;
}

const COMPOSER = defineComponent({
    name: "ChatComposer",
    props: ChatComposer.props,
    emits: ["update:modelValue", "update:files", "send", "stop", "cancelReply"],
    setup(_, { expose }) {
        expose({ focus: focusComposer });

        return () => h("div");
    },
});

const global = {
    renderStubDefaultSlot: true,
    stubs: { InfiniteScroll: false, ChatTurn: false, SwitchCase: false, TypeCase: false, ChatComposer: COMPOSER },
};

// The chat only puts its parts together, so they are drawn for real.
config.global.stubs = {
    ChatTurnList: false,
    ChatTurnEntries: false,
    ChatWriting: false,
    ChatMarksAbove: false,
    SwitchCase: false,
};

it("empties the composer as the message leaves", async () => {
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list() },
    });
    const composer = page.findComponent(ChatComposer);

    await composer.vm.$emit("update:modelValue", "Hello");
    await composer.vm.$emit("send");

    expect(submit).toHaveBeenCalledTimes(1);
    expect(page.findComponent(ChatComposer).props("modelValue")).toBe("");
});

it("holds back no reload with words, a reply and a file in its box, as the browser keeps them all", async () => {
    const page = shallowMount(ChatConversation, { props: { ...chat, entries: list() } });
    const composer = page.findComponent(ChatComposer);

    await composer.vm.$emit("update:modelValue", "Hello");
    await composer.vm.$emit("update:files", [new File(["a"], "a.txt")]);

    expect(composer.attributes("data-draft-kept")).toBeDefined();
    expect(page.find("[data-unsaved]").exists()).toBe(false);

    composer.vm.$emit("update:modelValue", "");
    composer.vm.$emit("update:files", []);
});

it("offers what other domains make of the typed words, but not of a message that holds files", async () => {
    const offer = { component: { owner: "Automation", path: "components/chat/AutomationOffer" } };
    const page = shallowMount(ChatConversation, { props: { ...chat, entries: list(), wordsOffers: [offer] } });
    const composer = page.findComponent(ChatComposer);
    const offered = () => page.findComponent(WordsOffers).props();

    await composer.vm.$emit("update:modelValue", "Every Friday at 16:00, tell me what we shipped");
    expect(offered()).toMatchObject({
        offers: [offer],
        words: "Every Friday at 16:00, tell me what we shipped",
        message: null,
    });

    await composer.vm.$emit("update:files", [new File(["a"], "a.txt")]);
    expect(offered()).toMatchObject({ words: "" });
});

it("keeps a refused message in its place with why, and sends it again on Try again", async () => {
    submit.mockClear();
    transformed.length = 0;
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list() },
        global,
    });
    const composer = page.findComponent(ChatComposer);

    await composer.vm.$emit("update:modelValue", "Hello");
    await composer.vm.$emit("send");
    await composer.vm.$emit("update:modelValue", "Meanwhile");
    submit.mock.calls[0][1].onError({ body: "Too long" });
    submit.mock.calls[0][1].onFinish();
    await nextTick();

    const refusedMessage = page.findComponent(ChatRefusedMessage);

    expect(page.find("[data-turn-refused]").exists()).toBe(true);
    expect([refusedMessage.props("text"), refusedMessage.props("reason")]).toEqual(["Hello", "Too long"]);
    expect(page.findComponent(ChatComposer).props("modelValue")).toBe("Meanwhile");

    await refusedMessage.vm.$emit("sendAgain");

    expect(submit).toHaveBeenCalledTimes(2);
    expect(transformed[1]?.()).toMatchObject({ body: "Hello" });
    expect(page.findComponent(ChatComposer).props("modelValue")).toBe("Meanwhile");
    expect(page.findComponent(ChatRefusedMessage).exists()).toBe(false);
});

it("puts a refused message back after what was typed since", async () => {
    submit.mockClear();
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list() },
        global,
    });
    const composer = page.findComponent(ChatComposer);

    await composer.vm.$emit("update:modelValue", "Hello");
    await composer.vm.$emit("send");
    await composer.vm.$emit("update:modelValue", "Meanwhile");
    submit.mock.calls[0][1].onError({});
    await nextTick();

    await page.findComponent(ChatRefusedMessage).vm.$emit("putBack");

    expect(page.findComponent(ChatComposer).props("modelValue")).toBe("Meanwhile\n\nHello");
    expect(page.findComponent(ChatRefusedMessage).exists()).toBe(false);
});

it("keeps two refused messages apart and sends each again by itself", async () => {
    submit.mockClear();
    transformed.length = 0;
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list() },
        global,
    });
    const composer = page.findComponent(ChatComposer);

    await composer.vm.$emit("update:modelValue", "First");
    await composer.vm.$emit("send");
    submit.mock.calls[0][1].onError({ body: "Too long" });
    submit.mock.calls[0][1].onFinish();
    await nextTick();
    await composer.vm.$emit("update:modelValue", "Second");
    await composer.vm.$emit("send");
    submit.mock.calls[1][1].onError({ body: "Too long" });
    submit.mock.calls[1][1].onFinish();
    await nextTick();

    const refusedMessages = page.findAllComponents(ChatRefusedMessage);

    expect(refusedMessages.map((message) => message.props("text"))).toEqual(["First", "Second"]);

    await refusedMessages[1].vm.$emit("sendAgain");

    expect(transformed.at(-1)?.()).toMatchObject({ body: "Second" });
    expect(page.findAllComponents(ChatRefusedMessage).map((message) => message.props("text"))).toEqual(["First"]);
});

it("sends a quote with its reply and both files in the order attached", async () => {
    submit.mockClear();
    post.mockClear();
    reload.mockClear();
    visit.mockClear();
    const written = { author: { name: "Sam" }, text: "First line of the message" };
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("m1", "message", written), entry("m2", "message", written)]) },
        global,
    });
    const composer = page.findComponent(ChatComposer);
    const files = [new File(["first"], "z.txt"), new File(["second"], "a.txt")];
    const body = "Look\n\n> First line\n> Second line\n\n";

    await vi.waitFor(() => expect(post).toHaveBeenCalledOnce());

    await composer.vm.$emit("update:modelValue", "Look");
    await page.findComponent(QuoteOffer).vm.$emit("quote", "m1", "First line\nSecond line");
    await composer.vm.$emit("update:files", files);

    expect(composer.props("modelValue")).toBe(body);
    expect(composer.props("replyTo")).toMatchObject({ id: "m1", authorName: "Sam" });

    await composer.vm.$emit("send");
    expect(submit).toHaveBeenCalledOnce();
    expect(submit.mock.calls[0][0]).toEqual({ method: "post", url: `/chats/${conversation.key}/messages` });
    expect(transformed.at(-1)?.()).toMatchObject({ body, files, repliesToMessageId: "m1", revision: 0 });

    submit.mock.calls[0][1].onSuccess();
    submit.mock.calls[0][1].onFinish();
    await nextTick();

    expect(submit).toHaveBeenCalledOnce();
    expect(post).toHaveBeenCalledOnce();
    expect(reload).not.toHaveBeenCalled();
    expect(visit).not.toHaveBeenCalled();
});

it("gives someone who reads along no message box and no reactions", async () => {
    const page = shallowMount(ChatConversation, {
        props: {
            ...chat,
            conversation: { ...conversation, mayWrite: false },
            entries: list([entry("m1", "message", { reactions: [] })]),
        },
        global,
    });

    post.mockClear();
    page.findComponent(ChatTurn).vm.$emit("react", page.findComponent(ChatTurn).props("turn").entry, "👍");

    expect(page.findComponent(ChatComposer).exists() || page.findComponent(COMPOSER).exists()).toBe(false);
    expect(post).not.toHaveBeenCalled();
});

it("opens at the message the address names", async () => {
    const asked = document.createElement("article");
    asked.id = "message-m1";
    asked.scrollIntoView = vi.fn();
    document.body.append(asked);
    window.history.replaceState({}, "", "?message=m1");

    shallowMount(ChatConversation, { props: { ...chat, entries: list([entry("m1", "message")]) } });
    await nextTick();

    expect(asked.scrollIntoView).toHaveBeenCalledOnce();

    asked.remove();
    window.history.replaceState({}, "", window.location.pathname);
});

it("opens the chat once, without reloading the page, when it comes on the screen", async () => {
    post.mockClear();
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("a1", "message")]) },
    });
    await nextTick();
    await page.setProps({ entries: list([entry("a1", "message"), entry("b1", "mark")]) });

    expect(post).toHaveBeenCalledTimes(1);
    expect(post.mock.calls[0][0]).toContain(`/chats/${conversation.key}/open`);
    expect(post.mock.calls[0][2]).toBeUndefined();
});

it("gives a reaction the viewer has not given, and takes back one the viewer gave", async () => {
    submit.mockClear();
    const reactions = [{ reaction: "👍", count: 1, isViewers: true }];
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("a1", "message", { reactions })]) },
        global: { ...global, stubs: { InfiniteScroll: false, ChatComposer: COMPOSER } },
    });
    const turn = page.findComponent(ChatTurn);
    const message = turn.props("turn").entry;

    await turn.vm.$emit("react", message, "👍");
    await turn.vm.$emit("react", message, "🎉");

    expect(submit.mock.calls.map(([address]) => address.method)).toEqual(["delete", "post"]);
});

it("puts the cursor back in the message box once a reaction is given", async () => {
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("a1", "message", { reactions: [] })]) },
        global,
    });
    const turn = page.findComponent(ChatTurn);
    focusComposer.mockClear();

    turn.vm.$emit("react", turn.props("turn").entry, "🎉");
    await nextTick();

    expect(focusComposer).toHaveBeenCalledOnce();
});

it("shows a message sent again only once when it had arrived", async () => {
    vi.useFakeTimers();
    submit.mockClear();
    const page = shallowMount(ChatConversation, { props: { ...chat, entries: list() } });
    const composer = page.findComponent(ChatComposer);
    const own = entry("m2", "message", { isByViewer: true, text: "Hello" });

    await composer.vm.$emit("update:modelValue", "Hello");
    await composer.vm.$emit("send");
    submit.mock.calls[0][1].onFinish();
    await page.setProps({ newestEntries: changes([entry("m1", "message"), own]) });
    vi.runOnlyPendingTimers();
    await nextTick();
    vi.useRealTimers();

    expect(submit).toHaveBeenCalledTimes(2);
    expect(page.findComponent(ChatPendingMessage).exists()).toBe(false);
});

it("lets go of a message the server took", async () => {
    submit.mockClear();
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list() },
        global,
    });
    const composer = page.findComponent(ChatComposer);

    await composer.vm.$emit("update:modelValue", "Hello");
    await composer.vm.$emit("send");
    submit.mock.calls[0][1].onSuccess();
    submit.mock.calls[0][1].onFinish();
    await nextTick();

    expect(page.findComponent(ChatRefusedMessage).exists()).toBe(false);
});

it("says at once that the turn stops, before the server answers", async () => {
    const stop = { url: "/actions/StopDriverRunCommand/r1", label: "Stop", isRequested: false };
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list(), agentTurn: { isWorking: true, isThinking: false, stop, moment: null } },
    });

    await page.findComponent(ChatComposer).vm.$emit("stop");

    expect(page.findComponent(ChatComposer).props("stop")).toEqual({ ...stop, isRequested: true });
    expect(post.mock.calls[0][0]).toBe("/actions/StopDriverRunCommand/r1");
    // On its own, or the message sent right after it cuts it off and the agent writes on.
    // And its answer brings the turn, also one whose live value got lost.
    expect(post.mock.calls[0][2]).toMatchObject({ async: true, only: ["agentTurn", "agentBar"] });
});

it("draws a change the agent did not run on yet above the first message it did not take, and else at the end", async () => {
    const change = {
        text: "Effort · High",
        state: "queued",
        mark: null,
        label: "Queued",
        action: null,
        usedUpUntil: null,
        reportedRecord: null,
        reporter: null,
    } as const;
    const message = (id: string, isRead: boolean): SavedEntry =>
        entry(id, "message", {
            actorId: "u1",
            isByViewer: true,
            delivery: { state: isRead ? "read" : "delivered", label: "", isRead },
        });
    const page = shallowMount(ChatConversation, {
        props: {
            ...chat,
            agentBar: { ...agentBar, change },
            entries: list([message("m1", true), message("m2", false)]),
        },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });
    const placesOf = (): string[] =>
        page
            .findAllComponents({ name: "ChatTurn" })
            .concat(page.findAllComponents({ name: "AgentChangeLine" }) as never)
            .sort((one, other) => (one.element.compareDocumentPosition(other.element) & 4 ? -1 : 1))
            .map((part) => (part.props("turn") as { entry: SavedEntry } | undefined)?.entry.id ?? "change");

    expect(placesOf()).toEqual(["m1", "change", "m2"]);

    await page.setProps({ entries: list([message("m1", true), message("m2", true)]), newestEntries: null });
    await page.setProps({ agentBar: { ...agentBar, change: null } });

    expect(placesOf()).toEqual(["m1", "m2"]);
});

it("follows the turn that arrives on its own, also while the agent starts and there is only a stop", async () => {
    const page = shallowMount(ChatConversation, { props: { ...chat, entries: list() } });
    const line = page.findComponent({ name: "ChatAgentLine" });
    const stop = { url: "/actions/StopDriverRunCommand/r1", label: "Stop", isRequested: false };

    expect(line.props("turn").isWorking).toBe(false);
    await page.setProps({ agentTurn: { isWorking: false, isThinking: false, stop, moment: null } });
    expect(line.props("turn").isWorking).toBe(false);
    expect(page.findComponent(ChatComposer).props("stop")).toEqual(stop);
    await page.setProps({ agentTurn: { isWorking: true, isThinking: false, stop, moment: null } });
    expect(line.props("turn").isWorking).toBe(true);
    expect(page.findComponent(ChatComposer).props("stop")).toEqual(stop);
    await page.setProps({ agentTurn: chat.agentTurn });
    expect(line.props("turn").isWorking).toBe(false);
});

it("shows Idle once a turn ended, though the news of its start arrives after that", async () => {
    const before = { ...agentBar, restingLabel: "Starting", moment: { runId: "r1", call: 4, isOver: true } };
    const page = shallowMount(ChatConversation, { props: { ...chat, agentBar: before, entries: list() } });
    const line = page.findComponent({ name: "ChatAgentLine" });
    const stop = { url: "/actions/StopDriverRunCommand/r2", label: "Stop", isRequested: false };
    const ended = { runId: "r2", call: 3, isOver: true };
    const running = { runId: "r2", call: 0, isOver: false };

    await page.setProps({
        agentBar: { ...agentBar, moment: ended },
        agentTurn: { isWorking: false, isThinking: false, stop: null, moment: ended },
    });
    await page.setProps({
        agentBar: before,
        agentTurn: { isWorking: true, isThinking: false, stop, moment: running },
    });

    expect(line.props("turn").isWorking).toBe(false);
    expect(line.props("bar").restingLabel).toBe("Idle");

    await page.setProps({ agentBar: { ...agentBar, restingLabel: "Starting", moment: ended } });

    expect(line.props("bar").restingLabel).toBe("Starting");
});

it("keeps your message and the message box on the screen while the agent gets ready", async () => {
    const starts = {
        title: "Ada is getting ready",
        readyTitle: "Ada is ready",
        description: null,
        starts: [{ id: "s", status: "running", secondsRunning: 0, failure: null, steps: [] }],
    };
    const page = shallowMount(ChatConversation, {
        props: { ...chat, agentStarts: starts as never, entries: list([entry("m1", "message")]) },
        global,
    });

    await nextTick();

    expect(page.findComponent({ name: "ChatTurnList" }).classes()).not.toContain("invisible");
    expect(page.find("[data-chat-start-show]").exists()).toBe(true);
    expect(page.get("[data-chat-footer]").classes()).not.toContain("invisible");
    expect(page.findComponent({ name: "ChatWriting" }).exists()).toBe(true);
});

it("draws the card of a record and reads its place in the chat again once the card changed the record", async () => {
    const card = { label: "Question 7", title: "Which database?" } as RecordCardData;
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("a1", "card", { card })]) },
        global,
    });

    const shown = page.findComponent(RecordCard);
    expect(shown.props("card")).toEqual(card);
    await shown.vm.$emit("changed");

    expect(reload).toHaveBeenCalledWith(expect.objectContaining({ only: ["entries"], data: { entries: "around:a1" } }));
});

it("never folds a compaction into the marks around it", () => {
    const line = { text: "Compacted", icon: "refresh" };
    const entries = [
        entry("x1", "mark", line),
        entry("x2", "mark", { ...line, isBoundary: true }),
        entry("x3", "mark", line),
    ];
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list(entries) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });

    const shown = page.findAllComponents(ChatTurn).map((turn) => turn.props("turn").marks.length);

    expect(shown).toEqual([1, 1, 1]);
});

it("shows a line that stands in the chat itself between the steps, and never among them", () => {
    const entries = [
        entry("x1", "mark"),
        entry("x2", "mark"),
        entry("x3", "mark", { isInline: true }),
        entry("x4", "mark", { isInline: true }),
        entry("x5", "mark"),
    ];
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list(entries) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });

    const shown = page.findAllComponents(ChatTurn).map((turn) => turn.props("turn").marks.length);

    expect(shown).toEqual([2, 1, 1, 1]);
});

it("groups lines of one sort right after each other, and no others", () => {
    const task = { isInline: true, groupLine: ":count tasks created" };
    const skill = { isInline: true, groupLine: ":count skills loaded" };
    const entries = [
        entry("x1", "mark", task),
        entry("x2", "mark", task),
        entry("x3", "mark", skill),
        entry("x4", "mark"),
        entry("x5", "mark", task),
        entry("m1", "message"),
        entry("x6", "mark", task),
    ];
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list(entries) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });

    const shown = page.findAllComponents(ChatTurn).map((turn) => turn.props("turn").marks.length);

    expect(shown).toEqual([2, 1, 1, 1, 1, 1]);
});

it("opens the record of a line beside the chat in place of a dialog", async () => {
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("x1", "mark", { isInline: true, href: "/chats/i1/tasks/t1" })]) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });

    await page.findComponent(ChatTurn).vm.$emit("openMark", "x1");

    expect(visit).toHaveBeenCalledWith("/chats/i1/tasks/t1", { preserveScroll: true, preserveState: true });
    expect(useDialog().opened.value).toBeFalsy();
});

it("opens the dialog of the mark that is chosen", async () => {
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("x1", "mark")]) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });

    await page.findComponent(ChatTurn).vm.$emit("openMark", "x1");

    expect(useDialog().opened.value?.reference).toEqual({ ...conversation.markDialog, recordId: "x1" });
    useDialog().close();
});

it("reads an open mark once when its line changes", async () => {
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("x1", "mark")]) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });

    await page.findComponent(ChatTurn).vm.$emit("openMark", "x1");
    reload.mockClear();

    await page.setProps({ newestEntries: changes([entry("x1", "mark", { text: "Updated" })]) });

    expect(reload).toHaveBeenCalledOnce();
    useDialog().close();
});

it("folds every mark between two messages into one turn", () => {
    const entries = [
        entry("m1", "message"),
        entry("x1", "mark", { text: "Read", icon: "document" }),
        entry("x2", "mark", { text: "Ran", icon: "command" }),
        entry("m2", "message"),
    ];
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list(entries) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });

    const shown = page.findAllComponents(ChatTurn).map((turn) => turn.props("turn").marks.length);

    expect(shown).toEqual([1, 2, 1]);
});

it("writes a quiet line of time before the first entry, after an hour's pause and on another day", () => {
    const times = [
        new Date(2026, 11, 11, 17, 48),
        new Date(2026, 11, 11, 18, 10),
        new Date(2026, 11, 11, 19, 30),
        new Date(2026, 11, 12, 9, 12),
    ].map((date) => date.toISOString());
    const entries = times.map((at, index) => entry(`m${index}`, "message", { at }));
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list(entries) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });

    const shown = page.findAllComponents(ChatDivider).map((divider) => divider.props("text"));
    const now = new Date();

    expect(shown).toEqual([dayTime(times[0], now), clockTime(times[2]), dayTime(times[3], now)]);
});

it("names the first of several authors and each that speaks after another, and ends a run of one author at a line of time", () => {
    const viewer = { actorId: "you", isByViewer: true };
    const ada = { actorId: "ada", isByViewer: false };
    const grace = { actorId: "grace", isByViewer: false };
    const later = { ...ada, at: "2026-12-12T13:00:00Z" };
    const entries = [
        entry("y1", "message", viewer),
        entry("a1", "message", ada),
        entry("y2", "message", viewer),
        entry("a2", "message", ada),
        entry("g1", "message", grace),
        entry("a3", "message", ada),
        entry("a4", "message", later),
    ];
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list(entries) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });

    const turns = page.findAllComponents(ChatTurn).map((turn) => turn.props("turn"));

    expect(turns.map((turn) => turn.showsName)).toEqual([false, true, false, false, true, true, false]);
    expect(turns[6]).toMatchObject({ continuesRun: false });
});

it("draws the agent's menu in the line below the message box only when the page hands it one", () => {
    const agentMenu = { label: "Agent", agent: { name: "Ada" } } as unknown as ChatAgentMenuData;
    const global = { stubs: { ChatAgentLine: false } };
    const handed = shallowMount(ChatConversation, { props: { ...chat, entries: list(), agentMenu }, global });
    const plain = shallowMount(ChatConversation, { props: { ...chat, entries: list() }, global });
    const line = handed.get("[data-chat-agent-line]");

    expect(line.element.previousElementSibling).toBe(handed.findComponent(ChatComposer).element);
    expect(line.find("[data-chat-agent-menu]").exists()).toBe(true);
    expect(plain.find("[data-chat-agent-menu]").exists()).toBe(false);
});

it("shows a sent message as it rises until the chat holds it, without a gap after the post returns", async () => {
    submit.mockClear();
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("m1", "message")]) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });
    const composer = page.findComponent(ChatComposer);

    await composer.vm.$emit("update:modelValue", "Hello");
    await composer.vm.$emit("send");
    submit.mock.calls[0][1].onSuccess();
    submit.mock.calls[0][1].onFinish();
    await nextTick();

    expect(page.findComponent(ChatPendingMessage).props("text")).toBe("Hello");

    const own = entry("m2", "message", { isByViewer: true, text: "Hello" });

    await page.setProps({ newestEntries: changes([entry("m1", "message"), own]) });

    expect(page.findComponent(ChatPendingMessage).exists()).toBe(false);
});

/** What the agent writes since a moment after every entry that names none. */
function writingOf(blocks: { html: string; code: null }[], beganAt = "z") {
    return {
        runId: "r1",
        actorId: "agent",
        position: 1,
        beganAt,
        thought: "Reads the file",
        isWhole: true,
        replies: blocks.length > 0 ? [{ position: beganAt, from: 0, blocks }] : [],
    };
}

it("keeps a message that came in while the agent wrote below its text, also while that grows and once it is saved", async () => {
    const text = [{ html: "<p>It is</p>", code: null }];
    const before = [entry("m1", "message", { position: "1,m1" }), entry("m2", "message", { position: "3,m2" })];
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list(before), agentText: writingOf(text, "2") } as never,
        global: { ...global, stubs: { ...global.stubs, Transition: false } },
    });

    const shownIds = (): string[] => page.findAllComponents(ChatTurn).map((turn) => turn.props("turn").entry.id);

    expect(shownIds()).toEqual(["m1", "writing-2", "m2"]);

    const longer = [...text, { html: "<p>there.</p>", code: null }];

    await page.setProps({ agentText: { ...writingOf(longer, "2"), position: 2 } } as never);

    expect(shownIds()).toEqual(["m1", "writing-2", "m2"]);

    const saved = entry("m3", "message", { position: "2,m3", actorId: "agent" });

    await page.setProps({ newestEntries: changes([...before, saved]) });

    expect(shownIds()).toEqual(["m1", "m3", "m2"]);
});

it.each([
    { written: "a reply", reply: [{ html: "<p>Working on it.</p>", code: null }], places: ["writing", "pending"] },
    { written: "only a thought", reply: [], places: ["pending", "writing"] },
])("puts a sent message where it stays while the agent writes $written", async ({ reply, places }) => {
    submit.mockClear();
    const agentText = writingOf(reply);
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("m1", "message")]), agentText } as never,
        global: { ...global, stubs: { ...global.stubs, ChatPendingMessage: false, Transition: false } },
    });
    const composer = page.findComponent(ChatComposer);

    await composer.vm.$emit("update:modelValue", "Hello");
    await composer.vm.$emit("send");

    const shown = page.findAll("[data-turn-pending], [data-turn-writing]");

    expect(shown.map((turn) => (turn.attributes("data-turn-pending") === undefined ? "writing" : "pending"))).toEqual(
        places,
    );
});

it("draws the message a sent one answers above it from the start", async () => {
    submit.mockClear();
    const answered = entry("m1", "message", {
        author: { name: "Ada" },
        text: "Which one?",
        isByViewer: false,
    });
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([answered]) },
        global,
    });
    const composer = page.findComponent(ChatComposer);

    await page.findComponent(ChatTurn).vm.$emit("replyTo", answered);
    await composer.vm.$emit("update:modelValue", "The blue one");
    await composer.vm.$emit("send");

    expect(page.findComponent(ChatPendingMessage).props("replyTo")).toEqual({
        id: "m1",
        authorName: "Ada",
        text: "Which one?",
        isByViewer: false,
    });
});

it("draws the line of time a sent message will get above its bubble, so nothing moves when it lands", async () => {
    submit.mockClear();
    const hourAgo = new Date(Date.now() - 2 * 3_600_000).toISOString();
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("m1", "message", { at: hourAgo })]) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false, ChatPendingMessage: false } },
    });
    const composer = page.findComponent(ChatComposer);

    await composer.vm.$emit("update:modelValue", "Hello");
    await composer.vm.$emit("send");

    const lines = page.findAllComponents(ChatDivider);

    expect(lines.at(-1)?.props("text")).toBe(timeLineOf(new Date().toISOString(), hourAgo, new Date()));
});

it("offers the way back to the newest message only while the reader scrolled up", async () => {
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("m1", "message"), entry("m2", "message")]) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });
    const log = page.get("[role=log]").element as HTMLElement;

    await nextTick();
    expect(page.find("[data-to-newest]").exists()).toBe(false);

    Object.defineProperty(log, "scrollHeight", { value: 2000, configurable: true });
    log.scrollTop = 900;
    log.dispatchEvent(new Event("scroll"));
    log.scrollTop = 100;
    log.dispatchEvent(new Event("scroll"));
    await nextTick();

    expect(page.find("[data-to-newest]").exists()).toBe(true);
});

it("stays where the reader is when a message is sent from higher up, and tells of what came in below", async () => {
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([entry("m1", "message"), entry("m2", "message")]) },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });
    const log = page.get("[role=log]").element as HTMLElement;

    await nextTick();
    Object.defineProperty(log, "scrollHeight", { value: 2000, configurable: true });
    log.scrollTop = 900;
    log.dispatchEvent(new Event("scroll"));
    log.scrollTop = 100;
    log.dispatchEvent(new Event("scroll"));
    await nextTick();
    log.scrollTo = vi.fn();

    const composer = page.findComponent(ChatComposer);

    await composer.vm.$emit("update:modelValue", "An answer");
    await composer.vm.$emit("send");
    await nextTick();

    expect(log.scrollTo).not.toHaveBeenCalled();
    expect(log.scrollTop).toBe(100);

    await page.setProps({ entries: list([entry("m1", "message"), entry("m2", "message"), entry("m3", "message")]) });
    await nextTick();

    expect(page.get("[data-to-newest]").html()).toContain("New messages");
});

it("sends messages written quickly after each other one by one, in their order, and shows them all", async () => {
    submit.mockClear();
    transformed.length = 0;
    submit.mockImplementation(function (this: { processing: boolean }) {
        this.processing = true;
    });

    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list() },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });
    const composer = page.findComponent(ChatComposer);

    for (const body of ["One", "Two", "Three"]) {
        composer.vm.$emit("update:modelValue", body);
        composer.vm.$emit("send");
    }

    await nextTick();

    expect(submit).toHaveBeenCalledTimes(1);
    expect(page.findAllComponents(ChatPendingMessage).map((one) => one.props("text"))).toEqual(["One", "Two", "Three"]);

    for (const call of [0, 1]) {
        const [, options] = submit.mock.calls[call];

        options.onSuccess();
        (submit.mock.contexts[call] as { processing: boolean }).processing = false;
        options.onFinish();
    }

    expect(transformed.map((values) => (values() as { body: string }).body)).toEqual(["One", "Two", "Three"]);
    submit.mockReset();
});

it("sends again, with the same key, what was still on its way when the page was loaded anew", async () => {
    submit.mockClear();
    transformed.length = 0;
    window.localStorage.setItem(
        `private:chat-outbox:${conversation.key}`,
        JSON.stringify([{ key: "k1", chat: conversation.key, body: "On its way", replyTo: null }]),
    );
    window.localStorage.setItem(`private:chat-draft:${conversation.key}`, "The next draft");

    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list() },
        global: { renderStubDefaultSlot: true, stubs: { InfiniteScroll: false } },
    });

    await vi.waitFor(() => expect(page.findComponent(ChatPendingMessage).exists()).toBe(true));

    expect(submit).toHaveBeenCalledTimes(1);
    expect(transformed[0]()).toMatchObject({ key: "k1", body: "On its way" });
    expect(page.findComponent(ChatPendingMessage).props("text")).toBe("On its way");
    expect(page.findComponent(ChatComposer).props("modelValue")).toBe("The next draft");

    submit.mock.calls[0][1].onSuccess();
    submit.mock.calls[0][1].onFinish();

    expect(window.localStorage.getItem(`private:chat-outbox:${conversation.key}`)).toBeNull();
    expect(window.localStorage.getItem(`private:chat-draft:${conversation.key}`)).toContain("The next draft");
});

it("takes the last message sent back into the box, saves the change and gives back what was being written", async () => {
    post.mockClear();
    const mine = entry("mine", "message", { isByViewer: true, text: "Helo" });
    const page = shallowMount(ChatConversation, {
        props: { ...chat, entries: list([mine, entry("theirs", "message", { text: "Hi" })]) },
        global: {
            renderStubDefaultSlot: true,
            stubs: { InfiniteScroll: false, ChatComposer: { ...COMPOSER, props: ["modelValue", "isEditing"] } },
        },
    });
    const composer = page.findComponent(ChatComposer);

    composer.vm.$emit("update:modelValue", "Half a thought");
    composer.vm.$emit("editLast");
    await nextTick();

    expect(composer.props()).toMatchObject({ modelValue: "Helo", isEditing: true });

    composer.vm.$emit("update:modelValue", "Hello");
    composer.vm.$emit("send");
    await nextTick();

    expect(post).toHaveBeenCalledWith(
        conversation.changeMessageHref,
        { message: mine.id, body: "Hello" },
        expect.anything(),
    );
    expect(composer.props()).toMatchObject({ modelValue: "Half a thought", isEditing: false });
    expect(page.findAllComponents(ChatTurn)[0].props("turn").entry).toMatchObject({ text: "Hello" });

    post.mock.calls[0][2].onError({});
    await nextTick();

    expect(page.findAllComponents(ChatTurn)[0].props("turn").entry).toMatchObject({ text: "Helo" });
});

describe("arrow up while the newest message has no answer yet", () => {
    beforeEach(() => {
        submit.mockClear();
        transformed.length = 0;
    });

    function opened(entries: SavedEntry[] = []) {
        const page = shallowMount(ChatConversation, {
            props: { ...chat, entries: list(entries) },
            global: {
                renderStubDefaultSlot: true,
                stubs: { InfiniteScroll: false, ChatComposer: { ...COMPOSER, props: ["modelValue", "isEditing"] } },
            },
        });
        const composer = page.findComponent(ChatComposer);

        async function write(body: string): Promise<void> {
            composer.vm.$emit("update:modelValue", body);
            composer.vm.$emit("send");
            await nextTick();
        }

        async function change(body: string): Promise<unknown> {
            composer.vm.$emit("editLast");
            await nextTick();
            const taken = composer.props("modelValue");

            await write(body);

            return taken;
        }

        return { page, composer, write, change };
    }

    function answer(call: number): void {
        submit.mock.calls[call][1].onSuccess();
        submit.mock.calls[call][1].onFinish();
    }

    function shownPending(page: ReturnType<typeof opened>["page"]): unknown[] {
        return page.findAllComponents(ChatPendingMessage).map((message) => message.props("text"));
    }

    function kept(): { key: string; body: string }[] {
        return JSON.parse(window.localStorage.getItem(`private:chat-outbox:${conversation.key}`) ?? "[]");
    }

    it("changes a message that waits its turn in its place, so its first words are never sent", async () => {
        const { page, write, change } = opened([entry("old", "message", { isByViewer: true })]);

        await write("First");
        await write("Secnd");

        expect(await change("Second")).toBe("Secnd");
        expect(shownPending(page)).toEqual(["First", "Second"]);
        expect(kept().map(({ body }) => body)).toEqual(["First", "Second"]);

        answer(0);

        expect(submit).toHaveBeenCalledTimes(2);
        expect(transformed[1]()).toMatchObject({ body: "Second" });
    });

    it("holds a message back while it is being changed, and sends it once that is left", async () => {
        const { composer, write } = opened();

        await write("First");
        await write("Second");
        composer.vm.$emit("editLast");
        answer(0);

        expect(submit).toHaveBeenCalledTimes(1);

        composer.vm.$emit("cancelEdit");

        expect(submit).toHaveBeenCalledTimes(2);
        expect(transformed[1]()).toMatchObject({ body: "Second" });
    });

    it("sends the new words of a message on its way after it, with the same key", async () => {
        const { page, write, change } = opened([entry("old", "message", { isByViewer: true })]);

        await write("Helo");

        expect(await change("Hello")).toBe("Helo");
        expect(shownPending(page)).toEqual(["Hello"]);
        expect(submit).toHaveBeenCalledTimes(1);

        answer(0);

        expect(transformed[1]()).toEqual({ ...(transformed[0]() as object), body: "Hello", revision: 1 });
        expect(kept()).toHaveLength(1);

        answer(1);

        expect(kept()).toHaveLength(0);
        expect(submit).toHaveBeenCalledTimes(2);
    });

    it("shows the new words in the chat when the message stands there before its answer came", async () => {
        const { page, write, change } = opened();

        await write("Helo");
        await change("Hello");
        await page.setProps({ entries: list([entry("new", "message", { isByViewer: true, text: "Helo" })]) });

        expect(shownPending(page)).toEqual([]);
        expect(page.findComponent(ChatTurn).props("turn").entry).toMatchObject({ text: "Hello" });

        answer(0);
        await nextTick();

        expect(shownPending(page)).toEqual([]);
        expect(transformed[1]()).toMatchObject({ body: "Hello" });
    });

    it("waits with the next try while the words change, and then sends the new ones", async () => {
        vi.useFakeTimers();
        const { composer, write } = opened();

        await write("Helo");
        composer.vm.$emit("editLast");
        submit.mock.calls[0][1].onFinish();
        vi.advanceTimersByTime(5000);

        expect(submit).toHaveBeenCalledTimes(1);

        await write("Hello");
        vi.advanceTimersByTime(1000);
        vi.useRealTimers();

        expect(submit).toHaveBeenCalledTimes(2);
        expect(transformed[1]()).toMatchObject({ body: "Hello" });
    });

    it("does not call a message changed that is only sent again while the chat shows it", async () => {
        vi.useFakeTimers();
        const { page, write } = opened();

        await write("Hello");
        await page.setProps({ entries: list([entry("new", "message", { isByViewer: true, text: "Hello" })]) });
        submit.mock.calls[0][1].onFinish();
        vi.advanceTimersByTime(1000);
        vi.useRealTimers();
        await nextTick();

        expect(submit).toHaveBeenCalledTimes(2);
        expect(shownPending(page)).toEqual([]);
        expect(page.findComponent(ChatTurn).props("turn").entry).not.toMatchObject({ isEdited: true });
    });

    it("sends a message that was refused again with its new words", async () => {
        const { page, write, change } = opened([entry("old", "message", { isByViewer: true })]);

        await write("Helo");
        submit.mock.calls[0][1].onError({ body: "Too long" });
        submit.mock.calls[0][1].onFinish();

        expect(await change("Hello")).toBe("Helo");
        expect(page.findComponent(ChatRefusedMessage).exists()).toBe(false);
        expect(transformed[1]()).toEqual({ ...(transformed[0]() as object), body: "Hello", revision: 1 });
    });
});

it("shows the card of a process in the chat or in the dock, never in both, and closes a failed one once seen", async () => {
    vi.useFakeTimers();
    visit.mockClear();

    let top = -400;
    const clientHeight = vi.spyOn(HTMLElement.prototype, "clientHeight", "get").mockReturnValue(600);
    const boxes = vi.spyOn(HTMLElement.prototype, "getBoundingClientRect").mockImplementation(function (
        this: HTMLElement,
    ) {
        const [start, height] = this.dataset.cardPlace === undefined ? [0, 600] : [top, 36];

        return { top: start, bottom: start + height } as DOMRect;
    });
    const style = document.createElement("style");
    style.textContent = "[data-card-place] { min-height: 36px; }";
    document.head.append(style);

    const card = {
        title: "Tests",
        status: "ended",
        iconStatus: "failed",
        badge: { label: "Failed", tone: "danger" },
        contextMenu: null,
        standsInChat: true,
    } as unknown as RecordCardData;
    const docked = {
        key: "d1",
        card,
        isPinned: false,
        isFinished: false,
        close: { href: "/close/d1", method: "post" },
        place: { entryId: "c1", position: "c1" },
    } as DockItemData;
    const page = shallowMount(menuHosted(ChatConversation), {
        attachTo: document.body,
        props: {
            ...chat,
            entries: list([entry("c1", "card", { card })]),
            dock: { chatKey: conversation.key, items: [docked] } as unknown as ChatDockData,
        },
        global: {
            ...global,
            stubs: {
                ...global.stubs,
                ChatConversation: false,
                ChatCardBars: false,
                ChatCardBar: false,
                Transition: false,
            },
        },
    });
    const shownAt = () => [
        page.find("[data-card-place]").findComponent(CollapsibleRecordCard).exists(),
        page.findComponent(ChatDock).props("dock")?.items.length === 1,
    ];

    await vi.advanceTimersByTimeAsync(1000);

    expect(shownAt()).toEqual([false, true]);
    expect(visit).not.toHaveBeenCalled();

    top = 100;
    page.get("[role=log]").element.dispatchEvent(new Event("scroll"));
    await vi.advanceTimersByTimeAsync(600);

    expect(shownAt()).toEqual([true, false]);
    expect(visit.mock.calls.map(([href]) => href)).toEqual(["/close/d1"]);

    style.remove();
    clientHeight.mockRestore();
    boxes.mockRestore();
    vi.useRealTimers();
});
