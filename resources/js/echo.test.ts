import { afterEach, expect, it, vi } from "vitest";
import type { ConnectionStatus } from "laravel-echo";
import { reconnectEverySecond } from "./echo";

afterEach(() => {
    vi.useRealTimers();
});

it("asks a lost connection to open again every second until it holds", () => {
    vi.useFakeTimers();
    let follow: (status: ConnectionStatus) => void = () => {};
    const connect = vi.fn();
    reconnectEverySecond({ connector: { onConnectionChange: (listener) => (follow = listener) }, connect });

    follow("disconnected");
    vi.advanceTimersByTime(3000);
    expect(connect).toHaveBeenCalledTimes(3);

    follow("connected");
    vi.advanceTimersByTime(3000);
    expect(connect).toHaveBeenCalledTimes(3);
});
