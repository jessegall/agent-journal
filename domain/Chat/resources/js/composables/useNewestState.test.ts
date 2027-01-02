// @vitest-environment happy-dom
import { afterEach, describe, expect, it } from "vitest";
import { effectScope, nextTick, ref, type EffectScope } from "vue";
import type { ChatRunMomentData } from "@generated/types/chat";
import { useNewestState } from "./useNewestState";

type Turn = { isWorking: boolean; moment: ChatRunMomentData | null };

const working = (call: number, runId = "run-1"): Turn => ({ isWorking: true, moment: { runId, call, isOver: false } });
const over = (call: number, runId = "run-1"): Turn => ({ isWorking: false, moment: { runId, call, isOver: true } });

/** Whether the page takes the value, as Inertia asks before it does. */
function takes(value: Turn | null, event = "value.agentTurn@inbox:one"): boolean {
    const payload = value ? { __inertia: { props: { agentTurn: value } } } : {};
    const detail = { props: ["agentTurn"], event, payload };

    return document.dispatchEvent(new CustomEvent("inertia:live", { cancelable: true, detail }));
}

describe("useNewestState", () => {
    let scope: EffectScope;

    function open(first: Turn) {
        const chat = ref("one");
        const given = ref(first);

        scope = effectScope();

        const newest = scope.run(() =>
            useNewestState(
                "agentTurn",
                () => chat.value,
                () => given.value,
            ),
        )!;

        return { chat, given, newest };
    }

    afterEach(() => scope.stop());

    it("refuses an older value that arrives together with the end of the turn", () => {
        open(working(1));

        expect(takes(over(2))).toBe(true);
        expect(takes(working(2))).toBe(false);
        expect(takes(working(1))).toBe(false);
    });

    it("takes the next turn, a value of another chat and one that is to be read", () => {
        open(over(2));
        takes(over(2));

        expect(takes(working(0, "run-2"))).toBe(true);
        expect(takes(working(0, "run-0"), "value.agentTurn@inbox:two")).toBe(true);
        expect(takes(null)).toBe(true);
    });

    it("keeps the newest of what the page reads, and starts anew in another chat", async () => {
        const { chat, given, newest } = open(over(2));

        given.value = working(1);
        await nextTick();
        expect(newest.value.isWorking).toBe(false);

        chat.value = "two";
        given.value = working(0, "run-0");
        await nextTick();
        expect(newest.value.isWorking).toBe(true);
    });

    it("stops listening once the chat closes", () => {
        open(working(1));
        takes(over(2));
        scope.stop();

        expect(takes(working(1))).toBe(true);
    });
});
