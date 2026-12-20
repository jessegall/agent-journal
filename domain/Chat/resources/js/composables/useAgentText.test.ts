// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick, reactive } from "vue";
import { beforeEach, expect, test, vi } from "vitest";
import { useAgentText } from "./useAgentText";
import type { ChatAgentTextData } from "@generated/types/chat";

const channel = vi.hoisted(() => ({ take: (_: unknown): void => undefined, reload: vi.fn() }));

vi.mock("@inertiajs/vue3", () => ({ router: { reload: channel.reload } }));
vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, listener: (payload: unknown) => void) => {
        channel.take = listener;
    },
}));

beforeEach(() => channel.reload.mockReset());

function think(number: number, position: number, thought: string): void {
    channel.take({ inboxId: "chat", words: { number, position, thought, from: 0, blocks: [] } });
}

function write(number: number, position: number, from: number, html: string[], inboxId = "chat"): void {
    channel.take({ inboxId, words: { number, position, thought: null, from, blocks: html.map(blockOf) } });
}

function blockOf(html: string): ChatAgentTextData["blocks"][number] {
    return { html, code: null };
}

function htmlOf(text: ReturnType<typeof useAgentText>): (string | null)[] {
    return text.reply.value.map((block) => block.html);
}

function shown() {
    const props = reactive({ conversation: { key: "chat" }, agentText: null, newest: "first" });
    let text!: ReturnType<typeof useAgentText>;

    mount({
        setup() {
            text = useAgentText(props as never, () => props.newest);

            return () => null;
        },
    });

    return { props, text };
}

test("a new thought takes the place of the one before it", () => {
    const { text } = shown();

    think(1, 1, "I read the file.");
    think(1, 2, "The test fails.");

    expect(text.thought.value).toBe("The test fails.");
    expect(text.reply.value).toEqual([]);
});

test("the reply grows by the blocks that changed and stays until its message shows", async () => {
    const { props, text } = shown();

    think(1, 1, "Ready.");
    write(2, 1, 0, ["<p>One</p>", "<p>Tw</p>"]);
    write(2, 2, 1, ["<p>Two</p>", "<p>Three</p>"]);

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

    write(1, 2, 0, ["<p>One two</p>"]);
    write(1, 1, 0, ["<p>One</p>"]);
    write(1, 2, 0, ["<p>One</p>"]);

    expect(htmlOf(text)).toEqual(["<p>One two</p>"]);
});

test("a page that missed words reads the text once and adds what came in meanwhile", async () => {
    const { props, text } = shown();

    write(3, 4, 1, ["<p>two</p>"]);
    write(3, 5, 1, ["<p>two three</p>"]);

    expect(channel.reload).toHaveBeenCalledOnce();

    props.agentText = {
        number: 3,
        position: 4,
        thought: null,
        from: 0,
        blocks: ["<p>one</p>", "<p>two</p>"].map(blockOf),
    } as never;
    await nextTick();
    channel.reload.mock.calls[0][0].onFinish();

    expect(htmlOf(text)).toEqual(["<p>one</p>\n<p>two three</p>"]);
    expect(channel.reload).toHaveBeenCalledOnce();
});

test("words of another chat change nothing", () => {
    const { text } = shown();

    write(1, 1, 0, ["<p>Elsewhere</p>"], "other");

    expect(text.reply.value).toEqual([]);
});
