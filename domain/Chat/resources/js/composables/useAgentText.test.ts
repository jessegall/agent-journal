// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick, reactive } from "vue";
import { beforeEach, expect, test, vi } from "vitest";
import { conversationHost } from "../conversationHost";
import { useAgentText } from "./useAgentText";
import type { ChatAgentTextData } from "@generated/types/chat";

const channel = vi.hoisted(() => ({ take: (_: unknown): void => undefined, gather: vi.fn() }));

vi.mock("@shared/liveReloadQueue", () => ({ liveReloads: { gather: channel.gather } }));
vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, listener: (payload: unknown) => void) => {
        channel.take = listener;
    },
}));

beforeEach(() => channel.gather.mockReset());

function think(runId: string, position: number, thought: string, from = 0): void {
    channel.take({ inboxId: "chat", words: { runId, position, thought, from, blocks: [] } });
}

function write(runId: string, position: number, from: number, html: string[], inboxId = "chat"): void {
    channel.take({ inboxId, words: { runId, position, thought: null, from, blocks: html.map(blockOf) } });
}

function blockOf(html: string): ChatAgentTextData["blocks"][number] {
    return { html, code: null };
}

function htmlOf(text: ReturnType<typeof useAgentText>): (string | null)[] {
    return text.reply.value.map((block) => block.html);
}

function shown(provide = {}) {
    const props = reactive({ conversation: { key: "chat" }, agentText: null, newest: "first" });
    let text!: ReturnType<typeof useAgentText>;

    const component = {
        setup() {
            text = useAgentText(props as never, () => props.newest);

            return () => null;
        },
    };

    mount(component, { global: { provide } });

    return { props, text };
}

test("a new thought takes the place of the one before it", () => {
    const { text } = shown();

    think("run", 1, "I read the file.");
    think("run", 2, "The test fails.");

    expect(text.thought.value).toBe("The test fails.");
    expect(text.reply.value).toEqual([]);
});

test("the reply grows by the blocks that changed and stays until its message shows", async () => {
    const { props, text } = shown();

    think("run", 1, "Ready.");
    write("run", 2, 0, ["<p>One</p>", "<p>Tw</p>"]);
    write("run", 3, 1, ["<p>Two</p>", "<p>Three</p>"]);

    expect(text.thought.value).toBe("");
    expect(htmlOf(text)).toEqual(["<p>One</p>\n<p>Two</p>\n<p>Three</p>"]);

    props.newest = "second";
    await nextTick();

    expect(text.reply.value).toEqual([]);
    expect([...text.writtenIds.value]).toEqual(["second"]);

    props.newest = "third";
    await nextTick();

    expect([...text.writtenIds.value]).toEqual(["second"]);
});

test("words that come late or twice change nothing", () => {
    const { text } = shown();

    write("run", 2, 0, ["<p>One two</p>"]);
    write("run", 1, 0, ["<p>One</p>"]);
    write("run", 2, 0, ["<p>One</p>"]);

    expect(htmlOf(text)).toEqual(["<p>One two</p>"]);
});

test("a page that missed words queues a read and adds what came in meanwhile", async () => {
    const { props, text } = shown();

    write("run", 4, 1, ["<p>two</p>"]);
    write("run", 5, 1, ["<p>two three</p>"]);

    expect(channel.gather).toHaveBeenCalledWith(["agentText"]);

    props.agentText = {
        runId: "run",
        position: 4,
        thought: null,
        from: 0,
        blocks: ["<p>one</p>", "<p>two</p>"].map(blockOf),
    } as never;
    await nextTick();

    expect(htmlOf(text)).toEqual(["<p>one</p>\n<p>two three</p>"]);
});

test("words of another chat change nothing", () => {
    const { text } = shown();

    write("run", 1, 0, ["<p>Elsewhere</p>"], "other");

    expect(text.reply.value).toEqual([]);
});

test("what is written stays while the agent thinks again, and its message takes its place", async () => {
    const { props, text } = shown();

    write("run", 1, 0, ["<p>One</p>"]);
    think("run", 2, "One more thing.", 1);

    expect(text.thought.value).toBe("One more thing.");
    expect(htmlOf(text)).toEqual(["<p>One</p>"]);

    write("run", 3, 1, ["<p>Two</p>"]);

    expect(text.thought.value).toBe("");
    expect(htmlOf(text)).toEqual(["<p>One</p>\n<p>Two</p>"]);

    props.newest = "second";
    await nextTick();

    expect(text.reply.value).toEqual([]);
});

test("a new turn starts with nothing of the one before", () => {
    const { text } = shown();

    write("run", 5, 0, ["<p>One</p>"]);
    think("next", 1, "I start.");

    expect(text.thought.value).toBe("I start.");
    expect(text.reply.value).toEqual([]);
});

test("words no message will hold leave the page once the server takes them back", () => {
    const { text } = shown();

    write("run", 1, 0, ["<p>As I said</p>"]);
    write("run", 2, 0, []);

    expect(text.reply.value).toEqual([]);
    expect(text.thought.value).toBe("");
});

test("a window over another page asks for the words of its own chat when it missed some", () => {
    const host = { isWindow: true, nameOf: (value: string) => `openConversations.chat.${value}`, holds: () => true };

    shown({ [conversationHost as symbol]: host });
    write("run", 4, 2, ["<p>Three</p>"]);

    expect(channel.gather).toHaveBeenCalledWith(["openConversations.chat.agentText"]);
});
