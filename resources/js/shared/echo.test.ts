// @vitest-environment happy-dom
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { ConnectionStatus } from "laravel-echo";
const reload = vi.fn();
const liveProps: Record<string, unknown> = { messages: {} };

vi.mock("@inertiajs/vue3", () => ({
    router: { reload },
    usePage: () => ({ liveProps }),
}));

const { channelsWaiting, reconnectEverySecond, signInToChannelWithRetries } = await import("@shared/echo");

const fetchMock = vi.fn();

beforeEach(() => {
    vi.stubGlobal("fetch", fetchMock);
    fetchMock.mockReset();
    reload.mockReset();
});

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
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

const answer = (status: number) => ({ ok: status < 400, status, json: async () => ({ auth: "key" }) });

it("tries a failed channel sign-in again with growing pauses, then reloads the live props once", async () => {
    vi.useFakeTimers();
    fetchMock.mockResolvedValueOnce(answer(502)).mockResolvedValueOnce(answer(502)).mockResolvedValueOnce(answer(200));

    const result = signInToChannelWithRetries("private-inbox.1", "1.1");
    await vi.advanceTimersByTimeAsync(0);
    expect(channelsWaiting.value).toBe(1);

    await vi.advanceTimersByTimeAsync(1000);
    expect(fetchMock).toHaveBeenCalledTimes(2);
    await vi.advanceTimersByTimeAsync(1999);
    expect(fetchMock).toHaveBeenCalledTimes(2);
    await vi.advanceTimersByTimeAsync(1);

    expect(await result).toEqual({ auth: "key" });
    await vi.advanceTimersByTimeAsync(0);
    expect(channelsWaiting.value).toBe(0);
    expect(reload).toHaveBeenCalledExactlyOnceWith({
        only: ["messages"],
        headers: { "Journal-Request-Cause": "automatic" },
        preserveErrors: true,
    });
});

it("tries again when the server gives no answer", async () => {
    vi.useFakeTimers();
    fetchMock.mockRejectedValueOnce(new TypeError("network")).mockResolvedValueOnce(answer(200));

    const result = signInToChannelWithRetries("private-inbox.2", "1.1");
    await vi.advanceTimersByTimeAsync(1000);

    expect(await result).toEqual({ auth: "key" });
});

it("does not try a refused channel sign-in again and does not reload", async () => {
    fetchMock.mockResolvedValue(answer(403));

    await expect(signInToChannelWithRetries("private-inbox.3", "1.1")).rejects.toThrow();

    expect(fetchMock).toHaveBeenCalledTimes(1);
    expect(channelsWaiting.value).toBe(0);
    expect(reload).not.toHaveBeenCalled();
});

it("does not reload after a sign-in that worked at once", async () => {
    fetchMock.mockResolvedValue(answer(200));

    await signInToChannelWithRetries("private-inbox.4", "1.1");
    await Promise.resolve();

    expect(reload).not.toHaveBeenCalled();
});
