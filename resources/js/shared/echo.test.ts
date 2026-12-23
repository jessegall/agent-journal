// @vitest-environment happy-dom
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { ConnectionStatus } from "laravel-echo";
import { HttpResponseError } from "@inertiajs/core";

const reload = vi.fn();
const request = vi.fn();
const liveProps: Record<string, unknown> = { messages: {} };

vi.mock("@inertiajs/vue3", () => ({
    http: { getClient: () => ({ request }) },
    router: { reload },
    usePage: () => ({ liveProps }),
}));

const { channelsWaiting, reconnectEverySecond, signInToChannelWithRetries } = await import("@shared/echo");

beforeEach(() => {
    request.mockReset();
    reload.mockReset();
});

afterEach(() => {
    vi.useRealTimers();
});

it("asks a lost connection to open again every second until it holds, and then says once that it is back", () => {
    vi.useFakeTimers();
    let follow: (status: ConnectionStatus) => void = () => {};
    const connect = vi.fn();
    const onBack = vi.fn();
    reconnectEverySecond({ connector: { onConnectionChange: (listener) => (follow = listener) }, connect }, onBack);

    follow("connecting");
    follow("connected");
    expect(onBack).not.toHaveBeenCalled();

    follow("disconnected");
    vi.advanceTimersByTime(3000);
    expect(connect).toHaveBeenCalledTimes(3);

    follow("connecting");
    follow("connected");
    vi.advanceTimersByTime(3000);
    expect(connect).toHaveBeenCalledTimes(3);
    expect(onBack).toHaveBeenCalledOnce();
});

const signedIn = { status: 200, data: JSON.stringify({ auth: "key" }), headers: {} };
const refusal = (status: number) => new HttpResponseError("refused", { status, data: "", headers: {} });

it("tries a failed channel sign-in again with growing pauses, then reloads the live props once", async () => {
    vi.useFakeTimers();
    request.mockRejectedValueOnce(refusal(502)).mockRejectedValueOnce(refusal(502)).mockResolvedValueOnce(signedIn);

    const result = signInToChannelWithRetries("private-inbox.1", "1.1");
    await vi.advanceTimersByTimeAsync(0);
    expect(channelsWaiting.value).toBe(1);

    await vi.advanceTimersByTimeAsync(1000);
    expect(request).toHaveBeenCalledTimes(2);
    await vi.advanceTimersByTimeAsync(1999);
    expect(request).toHaveBeenCalledTimes(2);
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
    request.mockRejectedValueOnce(new TypeError("network")).mockResolvedValueOnce(signedIn);

    const result = signInToChannelWithRetries("private-inbox.2", "1.1");
    await vi.advanceTimersByTimeAsync(1000);

    expect(await result).toEqual({ auth: "key" });
});

it("does not try a refused channel sign-in again and does not reload", async () => {
    request.mockRejectedValue(refusal(403));

    await expect(signInToChannelWithRetries("private-inbox.3", "1.1")).rejects.toThrow();

    expect(request).toHaveBeenCalledTimes(1);
    expect(channelsWaiting.value).toBe(0);
    expect(reload).not.toHaveBeenCalled();
});

it("does not reload after a sign-in that worked at once", async () => {
    request.mockResolvedValue(signedIn);

    await signInToChannelWithRetries("private-inbox.4", "1.1");
    await Promise.resolve();

    expect(reload).not.toHaveBeenCalled();
});
