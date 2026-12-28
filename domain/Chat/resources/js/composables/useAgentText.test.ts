// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick, reactive } from "vue";
import { beforeEach, expect, test, vi } from "vitest";
import { conversationHost } from "../conversationHost";
import { useAgentText } from "./useAgentText";
import type { ChatAgentTextData, ChatWrittenReplyData } from "@generated/types/chat";

const channel = vi.hoisted(() => ({ take: (_: unknown): void => undefined, gather: vi.fn() }));

vi.mock("@shared/liveReloadQueue", () => ({ liveReloads: { gather: channel.gather } }));
vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, listener: (payload: unknown) => void) => {
        channel.take = listener;
    },
}));

beforeEach(() => channel.gather.mockReset());

/** A moment of the chat, as the server places its texts and entries. */
function at(second: number): string {
    return `2026-12-28T10:00:0${second}.000000Z`;
}

function send(words: Partial<ChatAgentTextData>, inboxId = "chat"): void {
    channel.take({
        inboxId,
        words: { runId: "run", actorId: "agent", beganAt: at(1), thought: null, isWhole: false, replies: [], ...words },
    });
}

function think(position: number, thought: string, began = 1, runId = "run"): void {
    send({ runId, position, thought, beganAt: at(began) });
}

function write(position: number, from: number, html: string[], began = 1, inboxId = "chat"): void {
    send({ position, beganAt: at(began), replies: [replyOf(began, from, html)] }, inboxId);
}

function replyOf(began: number, from: number, html: string[]): ChatWrittenReplyData {
    return { position: at(began), from, blocks: html.map((words) => ({ html: words, code: null })) };
}

function message(id: string, second: number, actorId = "agent") {
    return { id, type: "message", actorId, position: `${at(second)},${id}`, isByViewer: actorId === "me" };
}

function shown(provide = {}) {
    const props = reactive({ conversation: { key: "chat" }, agentText: null, entries: [message("first", 0)] });
    let text!: ReturnType<typeof useAgentText>;

    const component = {
        setup() {
            text = useAgentText(props as never, () => props.entries as never);

            return () => null;
        },
    };

    mount(component, { global: { provide } });

    return { props, text };
}

function htmlOf(text: ReturnType<typeof useAgentText>): (string | null)[][] {
    return text.replies.value.map(({ blocks }) => blocks.map((block) => block.html));
}

test("a new thought takes the place of the one before it", () => {
    const { text } = shown();

    think(1, "I read the file.");
    think(2, "The test fails.");

    expect(text.thought.value).toBe("The test fails.");
    expect(text.replies.value).toEqual([]);
});

test("the reply grows by the blocks that changed and stays until its message shows", async () => {
    const { props, text } = shown();

    think(1, "Ready.");
    write(2, 0, ["<p>One</p>", "<p>Tw</p>"], 2);
    write(3, 1, ["<p>Two</p>", "<p>Three</p>"], 2);

    expect(text.thought.value).toBe("");
    expect(htmlOf(text)).toEqual([["<p>One</p>\n<p>Two</p>\n<p>Three</p>"]]);

    props.entries = [...props.entries, message("second", 2)];
    await nextTick();

    expect(text.replies.value).toEqual([]);
    expect([...text.writtenIds.value]).toEqual(["second"]);

    props.entries = [...props.entries, message("third", 3)];
    await nextTick();

    expect([...text.writtenIds.value]).toEqual(["second"]);
});

test("a text keeps its place and its words when somebody else writes in the chat meanwhile", async () => {
    const { props, text } = shown();

    write(1, 0, ["<p>One</p>"], 1);
    props.entries = [...props.entries, message("mine", 2, "me"), message("other", 3, "ada")];
    await nextTick();
    write(2, 1, ["<p>Two</p>"], 1);

    expect(htmlOf(text)).toEqual([["<p>One</p>\n<p>Two</p>"]]);
    expect(text.replies.value.map(({ position }) => position)).toEqual([at(1)]);
    expect(channel.gather).not.toHaveBeenCalled();
});

test("a message takes the place of its own text and leaves the one the agent began since", async () => {
    const { props, text } = shown();

    write(1, 0, ["<p>One</p>"], 1);
    write(2, 0, ["<p>Next</p>"], 3);
    props.entries = [...props.entries, message("one", 1)];
    await nextTick();
    write(3, 1, ["<p>line</p>"], 3);

    expect(htmlOf(text)).toEqual([["<p>Next</p>\n<p>line</p>"]]);
    expect([...text.writtenIds.value]).toEqual(["one"]);
});

test("words that come late or twice change nothing", () => {
    const { text } = shown();

    write(1, 0, ["<p>One</p>"]);
    write(2, 0, ["<p>One two</p>"]);
    write(1, 0, ["<p>One</p>"]);
    write(2, 0, ["<p>One</p>"]);

    expect(htmlOf(text)).toEqual([["<p>One two</p>"]]);
});

test("a page that missed words queues a read and adds what came in meanwhile", async () => {
    const { props, text } = shown();

    write(4, 1, ["<p>two</p>"]);
    write(5, 1, ["<p>two three</p>"]);

    expect(channel.gather).toHaveBeenCalledWith(["agentText"]);

    props.agentText = {
        runId: "run",
        actorId: "agent",
        position: 4,
        beganAt: at(1),
        thought: null,
        isWhole: true,
        replies: [replyOf(1, 0, ["<p>one</p>", "<p>two</p>"])],
    } as never;
    await nextTick();

    expect(htmlOf(text)).toEqual([["<p>one</p>\n<p>two three</p>"]]);
});

test("words of another chat change nothing", () => {
    const { text } = shown();

    write(1, 0, ["<p>Elsewhere</p>"], 1, "other");

    expect(text.replies.value).toEqual([]);
});

test("what is written stays while the agent thinks again, and its message takes its place", async () => {
    const { props, text } = shown();

    write(1, 0, ["<p>One</p>"], 1);
    think(2, "One more thing.", 2);

    expect(text.thought.value).toBe("One more thing.");
    expect(htmlOf(text)).toEqual([["<p>One</p>"]]);

    write(3, 0, ["<p>Two</p>"], 3);

    expect(text.thought.value).toBe("");
    expect(htmlOf(text)).toEqual([["<p>One</p>"], ["<p>Two</p>"]]);

    props.entries = [...props.entries, message("one", 1), message("two", 3)];
    await nextTick();

    expect(text.replies.value).toEqual([]);
    expect([...text.writtenIds.value]).toEqual(["one", "two"]);
});

test("a thought stays when an older message shows, and goes once a later one does", async () => {
    const { props, text } = shown();

    think(1, "I look.", 2);
    props.entries = [...props.entries, message("late", 1)];
    await nextTick();

    expect(text.thought.value).toBe("I look.");

    props.entries = [...props.entries, message("answer", 3)];
    await nextTick();

    expect(text.thought.value).toBe("");
});

test("a new run starts with nothing of the one before", () => {
    const { text } = shown();

    write(1, 0, ["<p>One</p>"]);
    think(1, "I start.", 2, "next");

    expect(text.thought.value).toBe("I start.");
    expect(text.replies.value).toEqual([]);
});

test("words no message will hold leave the page once the server takes them back", () => {
    const { text } = shown();

    write(1, 0, ["<p>As I said</p>"]);
    send({ position: 2, isWhole: true });

    expect(text.replies.value).toEqual([]);
    expect(text.thought.value).toBe("");
});

test("a window over another page asks for the words of its own chat when it missed some", () => {
    const host = { isWindow: true, nameOf: (value: string) => `openConversations.chat.${value}`, holds: () => true };

    shown({ [conversationHost as symbol]: host });
    write(4, 2, ["<p>Three</p>"]);

    expect(channel.gather).toHaveBeenCalledWith(["openConversations.chat.agentText"]);
});
