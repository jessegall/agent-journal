// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { LONGEST_SHOWING_MS, ROLL_MS, STILL_AFTER_MS } from "../../composables/useActivityQueue";
import AgentStatusLine from "./AgentStatusLine.vue";
import StartedAgentNow from "./StartedAgentNow.vue";
import type { StartedAgentNowData } from "@generated/types/chat";

const SHOWN_MS = ROLL_MS + LONGEST_SHOWING_MS;

const reading = nowOf({ line: "Reads Order.php", runningSince: "2026-12-28T20:00:00Z" });
const thinking = nowOf({ label: "Thinking" });

function nowOf(given: Partial<StartedAgentNowData>): StartedAgentNowData {
    return { status: "running", label: "At work", line: null, text: null, runningSince: null, ...given };
}

function opened(now: StartedAgentNowData) {
    const view = mount(StartedAgentNow, { props: { now }, global: { stubs: { AgentStatusLine: true } } });

    return {
        become: (next: StartedAgentNowData) => view.setProps({ now: next }),
        status: () => {
            const { label, command, runningSince } = view.getComponent(AgentStatusLine).props();

            return { label, command: command?.title ?? null, runningSince };
        },
    };
}

async function after(milliseconds: number): Promise<void> {
    vi.advanceTimersByTime(milliseconds);
    await nextTick();
}

beforeEach(() => vi.useFakeTimers());
afterEach(() => vi.useRealTimers());

it("keeps a command in sight for a while after it is done, and only then says that the child thinks", async () => {
    const header = opened(reading);

    expect(header.status()).toEqual({
        label: "At work",
        command: "Reads Order.php",
        runningSince: "2026-12-28T20:00:00Z",
    });

    await header.become(thinking);

    expect(header.status()).toEqual({ label: "At work", command: "Reads Order.php", runningSince: null });

    await after(SHOWN_MS + STILL_AFTER_MS);

    expect(header.status()).toEqual({ label: "Thinking", command: null, runningSince: null });
});

it("shows each command for its least time before the next one", async () => {
    const header = opened(reading);

    await header.become(nowOf({ line: "Runs the tests", runningSince: "2026-12-28T20:00:01Z" }));

    expect(header.status().command).toBe("Reads Order.php");

    await after(SHOWN_MS);

    expect(header.status()).toEqual({
        label: "At work",
        command: "Runs the tests",
        runningSince: "2026-12-28T20:00:01Z",
    });
});

it("says at once that the child waits", async () => {
    const header = opened(reading);

    await header.become(nowOf({ status: "waiting", label: "Needs you", line: "An answer" }));

    expect(header.status()).toEqual({ label: "Needs you", command: null, runningSince: null });
});

it("says at once what a child that thinks does when its page opens", () => {
    expect(opened(thinking).status()).toEqual({ label: "Thinking", command: null, runningSince: null });
});

it("goes on with the time of a command that runs for long", async () => {
    const header = opened(reading);

    await after(SHOWN_MS + STILL_AFTER_MS);

    expect(header.status()).toEqual({
        label: "At work",
        command: "Reads Order.php",
        runningSince: "2026-12-28T20:00:00Z",
    });
});
