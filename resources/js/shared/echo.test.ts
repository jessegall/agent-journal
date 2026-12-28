// @vitest-environment happy-dom
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { HttpResponseError } from "@inertiajs/core";

const reload = vi.fn();
const request = vi.fn();
const liveProps: Record<string, unknown> = { messages: {} };

vi.mock("@inertiajs/vue3", () => ({
    http: { getClient: () => ({ request }) },
    router: { reload },
    usePage: () => ({ liveProps }),
}));

/** A Pusher client that opens no connection and keeps what was asked of it. */
class FakePusher {
    readonly calls: string[] = [];
    readonly subscribed: string[] = [];
    readonly connection = {
        state: "connecting",
        socket_id: "1.1",
        bind: (_name: string, listener: () => void) => void this.listeners.add(listener),
        unbind: (_name: string, listener: () => void) => void this.listeners.delete(listener),
    };
    private readonly listeners = new Set<() => void>();

    constructor() {
        clients.push(this);
    }

    become(state: string): void {
        this.connection.state = state;
        this.listeners.forEach((listener) => listener());
    }

    connect(): void {
        this.calls.push("connect");
    }

    disconnect(): void {
        this.calls.push("disconnect");
    }

    subscribe(name: string): { bind: () => void; bind_global: () => void } {
        this.subscribed.push(name);

        return { bind: () => {}, bind_global: () => {} };
    }
}

const clients: FakePusher[] = [];

vi.mock("pusher-js", () => ({ default: FakePusher }));

const { channelsWaiting, journalEcho, reconnect, signInToChannelWithRetries } = await import("@shared/echo");

beforeEach(() => {
    request.mockReset();
    reload.mockReset();
});

afterEach(() => {
    vi.useRealTimers();
});

it("keeps the tab's one client through a loss and a press on Try again", () => {
    const { connector } = journalEcho();
    const statuses: string[] = [];

    journalEcho().private("inbox.1");
    connector.onConnectionChange((status) => statuses.push(status));

    clients[0].become("unavailable");
    reconnect();
    clients[0].become("connected");

    expect(clients).toHaveLength(1);
    expect(clients[0].calls).toEqual(["disconnect", "connect"]);
    expect(clients[0].subscribed).toEqual(["private-inbox.1"]);
    expect(journalEcho().connector).toBe(connector);
    expect(statuses).toEqual(["failed", "connected"]);
    expect(reload).not.toHaveBeenCalled();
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
