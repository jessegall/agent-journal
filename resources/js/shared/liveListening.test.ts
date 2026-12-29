// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";
import { effectScope, ref } from "vue";

const channel = vi.hoisted(() => ({
    subscription: { subscribed: false },
    heard: null as null | (() => void),
    listeners: new Map<string, () => void>(),
    subscribed(then: () => void) {
        this.heard = then;
    },
    listen(event: string, then: () => void) {
        this.listeners.set(event, then);
    },
    stopListening(event: string) {
        this.listeners.delete(event);
    },
}));

vi.mock("@shared/echo", () => ({
    journalEcho: () => ({ connector: { channels: { "private-journal.user.1": channel } } }),
}));

const { followAnswer, useAskOnceListening } = await import("./liveListening");

beforeEach(() => {
    vi.useFakeTimers();
    channel.heard = null;
    channel.listeners.clear();
});

describe("useAskOnceListening", () => {
    it("asks once more when the answer came before the tab listened", () => {
        const ask = vi.fn();

        effectScope().run(() => useAskOnceListening(() => true, ask));
        vi.runAllTimers();
        expect(ask).not.toHaveBeenCalled();

        channel.heard?.();
        expect(ask).toHaveBeenCalledOnce();
    });

    it("asks nothing once the answer is there", async () => {
        const ask = vi.fn();
        const isWaiting = ref(true);

        effectScope().run(() => useAskOnceListening(() => isWaiting.value, ask));
        vi.runAllTimers();
        isWaiting.value = false;
        channel.heard?.();

        expect(ask).not.toHaveBeenCalled();
    });
});

describe("followAnswer", () => {
    it("asks at each event until it is ended", () => {
        const ask = vi.fn();
        const stop = followAnswer([".Read@account:1"], false, ask);

        channel.listeners.get(".Read@account:1")?.();
        stop();

        expect(ask).toHaveBeenCalledOnce();
        expect(channel.listeners.size).toBe(0);
    });
});
