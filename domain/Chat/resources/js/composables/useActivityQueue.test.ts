// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { defineComponent } from "vue";
import { ROLL_MS, showingTime, useActivityQueue } from "./useActivityQueue";

beforeEach(() => vi.useFakeTimers());
afterEach(() => vi.useRealTimers());

/**
 * The queue inside a mounted component, as a component uses it.
 */
function mountedQueue(): ReturnType<typeof useActivityQueue> {
    let queue: ReturnType<typeof useActivityQueue> | null = null;
    mount(
        defineComponent({
            setup() {
                queue = useActivityQueue();

                return () => null;
            },
        }),
    );

    return queue!;
}

const command = (key: string) => ({ key, program: "echo", arguments: key });

it("shows each command for 250 ms, shorter by 50 ms for each from the fifth waiting, never under 50 ms", () => {
    expect(showingTime(0)).toBe(250);
    expect(showingTime(4)).toBe(250);
    expect(showingTime(5)).toBe(200);
    expect(showingTime(8)).toBe(50);
    expect(showingTime(19)).toBe(50);
});

it("shows the commands one after another for their least time after they rolled into place", () => {
    const queue = mountedQueue();

    queue.push(command("a"));
    queue.push(command("b"));
    expect(queue.shown.value?.key).toBe("a");

    vi.advanceTimersByTime(ROLL_MS + 249);
    expect(queue.shown.value?.key).toBe("a");

    vi.advanceTimersByTime(1);
    expect(queue.shown.value?.key).toBe("b");
});

it("drops the oldest waiting command past twenty", () => {
    const queue = mountedQueue();

    for (const key of ["shown", ...Array.from({ length: 21 }, (_, index) => `w${index}`)]) {
        queue.push(command(key));
    }
    vi.advanceTimersByTime(ROLL_MS + 250);

    expect(queue.shown.value?.key).toBe("w1");
});

it("turns to thinking five seconds after the last command with nothing new", () => {
    const queue = mountedQueue();

    queue.push(command("a"));
    vi.advanceTimersByTime(ROLL_MS + 250 + 4999);
    expect(queue.isThinking.value).toBe(false);

    vi.advanceTimersByTime(1);
    expect(queue.isThinking.value).toBe(true);

    queue.push(command("b"));
    expect(queue.isThinking.value).toBe(false);
});
