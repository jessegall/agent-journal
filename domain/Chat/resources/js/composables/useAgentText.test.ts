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

function write(
    type: ChatAgentTextData["type"],
    number: number,
    position: number,
    words: string,
    inboxId = "chat",
): void {
    channel.take({ inboxId, words: { type, number, position, words } });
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

test("the line holds the last whole sentence the agent thinks", () => {
    const { text } = shown();

    write("thinking", 1, 1, "I read the file. The test");

    expect(text.thought.value).toBe("I read the file.");

    write("thinking", 1, 2, " fails.");

    expect(text.thought.value).toBe("The test fails.");
    expect(text.reply.value).toBe("");
});

test("the reply grows and stays until its message shows", async () => {
    const { props, text } = shown();

    write("thinking", 1, 1, "Ready.");
    write("reply", 2, 1, "![reply:inbox=1,message=2] It");
    write("reply", 2, 2, " works.");

    expect(text.thought.value).toBe("");
    expect(text.reply.value).toBe("It works.");

    props.newest = "second";
    await nextTick();

    expect(text.reply.value).toBe("");
});

test("a page that missed words reads the text once and adds what came in meanwhile", async () => {
    const { props, text } = shown();

    write("reply", 3, 4, " three");
    write("reply", 3, 5, " four");

    expect(channel.reload).toHaveBeenCalledOnce();

    props.agentText = { type: "reply", number: 3, position: 4, words: "one two three" } as never;
    await nextTick();
    channel.reload.mock.calls[0][0].onFinish();

    expect(text.reply.value).toBe("one two three four");
    expect(channel.reload).toHaveBeenCalledOnce();
});

test("words of another chat change nothing", () => {
    const { text } = shown();

    write("reply", 1, 1, "Elsewhere", "other");

    expect(text.reply.value).toBe("");
});
