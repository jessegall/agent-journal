import { afterEach, describe, expect, it, vi } from "vitest";
import { effectScope, type EffectScope } from "vue";
import type { EarlierOutputData, LaterOutputData, TerminalOutputData } from "@generated/types/chat";

type Handler = (payload: unknown) => void;
const handlers = new Map<string, Handler>();
const answers: { key: string; value: TerminalOutputData }[] = [];
const asked: { key: string; input: unknown }[] = [];

vi.mock("@shared/liveEvents", () => ({
    listenOnUserChannel: (event: string, handler: Handler) => {
        handlers.set(event, handler);

        return () => handlers.delete(event);
    },
}));

vi.mock("@shared/loaders", () => ({
    load: async (loader: { key: string }, input: unknown) => {
        asked.push({ key: loader.key, input });
        const answer = answers.shift();

        return { status: "ok", value: answer?.value };
    },
    LoaderCancelled: class extends Error {},
    chatEarlierOutput: { key: "chat.earlier-output", replyKey: "load_chat_earlier_output" },
    chatLaterOutput: { key: "chat.later-output", replyKey: "load_chat_later_output" },
}));

const { useTerminalOutput } = await import("./useTerminalOutput");

const earlier: EarlierOutputData = { runId: "run-1", segmentId: "segment-1", streams: ["stdout"], before: 40 };
const later: LaterOutputData = { runId: "run-1", segmentId: "segment-1", starts: [{ stream: "stdout", byte: 60 }] };

function output(lines: string[], isLastLineOpen = false, next: Partial<TerminalOutputData> = {}): TerminalOutputData {
    return {
        runId: "run-1",
        blocks: [{ stream: "stdout", lines, isLastLineOpen }],
        stream: "stdout",
        earlier: null,
        later: null,
        ...next,
    };
}

let scope: EffectScope;

function follow() {
    scope = effectScope();
    const shown = scope.run(() => useTerminalOutput(() => output(["3", "4"], true, { earlier, later })));

    if (shown === undefined) throw new Error("The scope ran nothing.");

    return shown;
}

describe("useTerminalOutput", () => {
    afterEach(() => {
        scope.stop();
        answers.length = 0;
        asked.length = 0;
    });

    it("reads the earlier lines from where its lines start and puts them above", async () => {
        const terminal = follow();
        answers.push({ key: "chat.earlier-output", value: output(["1", "2"]) });

        await terminal.readEarlier();

        expect(asked[0]).toEqual({ key: "chat.earlier-output", input: earlier });
        expect(terminal.lines.value).toEqual(["1", "2", "3", "4"]);
        expect(terminal.hasEarlier.value).toBe(false);
    });

    it("reads only the lines after its cursor when its run printed more, and takes the open line again whole", async () => {
        const terminal = follow();
        const next: LaterOutputData = { ...later, starts: [{ stream: "stdout", byte: 70 }] };
        answers.push({ key: "chat.later-output", value: output(["4", "5"], false, { later: next }) });

        handlers.get("process.output-changed")?.({ runId: "run-1" });
        await vi.waitFor(() => expect(terminal.lines.value).toEqual(["3", "4", "5"]));

        expect(asked[0]).toEqual({ key: "chat.later-output", input: later });
    });

    it("leaves another run's output alone", () => {
        follow();

        handlers.get("process.output-changed")?.({ runId: "run-2" });

        expect(asked).toEqual([]);
    });
});
