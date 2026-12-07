import type { ScriptTraceStep } from "@generated/types/scripts";
import { effectScope, nextTick, ref } from "vue";
import { afterEach, describe, expect, it, vi } from "vitest";
import { useScriptPlayback } from "./scriptPlayback";

const trace: ScriptTraceStep[] = [
    { node: "EVENT Example", label: "Trigger", port: "start", next: "line-2", effects: [] },
    { node: "line-2", label: "IF event.active", port: "true", next: "line-3", effects: [] },
    { node: "line-3", label: "YIELD", port: "returned", next: "done", effects: [{ type: "guidance", text: "Review", inbox: null }] },
];

afterEach(() => vi.useRealTimers());

describe("script playback", () => {
    it("steps the recorded nodes in order, highlights the taken port and stops at the last effect", () => {
        vi.useFakeTimers();
        const scope = effectScope();
        const player = scope.run(() => useScriptPlayback(ref(trace)))!;
        player.play();
        expect(player.frame.value?.node).toBe("EVENT Example");

        vi.advanceTimersByTime(650);
        expect(player.frame.value?.port).toBe("true");
        expect(player.path.value).toEqual(trace.slice(0, 2));

        vi.advanceTimersByTime(650);
        expect(player.frame.value?.effects[0]?.text).toBe("Review");
        expect(player.playing.value).toBe(false);

        player.advance();
        expect(player.position.value).toBe(2);

        player.play();
        expect(player.position.value).toBe(0);
        scope.stop();
        expect(vi.getTimerCount()).toBe(0);
    });

    it("pauses without advancing and resets when a different scenario is selected", async () => {
        vi.useFakeTimers();
        const scope = effectScope();
        const selected = ref(trace);
        const player = scope.run(() => useScriptPlayback(selected))!;
        player.play();
        player.pause();

        vi.advanceTimersByTime(2000);
        expect(player.position.value).toBe(0);
        player.advance();
        expect(player.position.value).toBe(1);

        selected.value = [trace[0]];
        await nextTick();
        expect(player.position.value).toBe(0);
        expect(player.playing.value).toBe(false);
        scope.stop();
    });
});
