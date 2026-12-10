// @vitest-environment happy-dom
import { HttpNetworkError, HttpResponseError } from "@inertiajs/core";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { effectScope } from "vue";

type Post = { url: string; data: Record<string, unknown>; resolve: (body: unknown) => void; reject: (error: unknown) => void; refuse: () => void };
type PostOptions = { onError?: (errors: Record<string, string>) => void };

const posts: Post[] = [];
const cancels: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    useHttp: (data: Record<string, unknown>) => {
        const client: Record<string, unknown> = {
            ...data,
            processing: false,
            hasErrors: false,
            cancel: () => { cancels.push(String(client.attemptId ?? "begin")); },
            post: (url: string, options?: PostOptions) => new Promise((resolve, reject) => {
                client.processing = true;
                const { processing: _processing, hasErrors: _hasErrors, cancel: _cancel, post: _post, ...body } = client;
                const finish = (settle: () => void) => {
                    client.processing = false;
                    settle();
                };
                posts.push({
                    url,
                    data: body,
                    resolve: (reply) => finish(() => resolve(reply)),
                    reject: (error) => finish(() => reject(error)),
                    refuse: () => finish(() => {
                        options?.onError?.({});
                        resolve(undefined);
                    }),
                });
            }),
        };

        return client;
    },
}));

const { decodeStatus, useGithubDeviceAttempt } = await import("./useGithubDeviceAttempt");

const ATTEMPT_ID = "6f1c2b3a-4d5e-4f60-8a7b-9c0d1e2f3a4b";
const addresses = { begin: "/sign-in", poll: "/sign-in/poll", cancel: "/sign-in/cancel" };
const code = { attemptId: ATTEMPT_ID, userCode: "WDJB-MJHT", verificationAddress: "https://github.com/login/device", waitSeconds: 5 };

function responseError(status: number): HttpResponseError {
    return new HttpResponseError("refused", { status, data: "", headers: {} });
}

async function settle(): Promise<void> {
    await vi.advanceTimersByTimeAsync(0);
}

async function started() {
    const scope = effectScope();
    const attempt = scope.run(() => useGithubDeviceAttempt(addresses))!;
    void attempt.begin();
    posts.at(-1)!.resolve(code);
    await settle();

    return { scope, attempt };
}

function pollsSent(): Post[] {
    return posts.filter((post) => post.url === addresses.poll);
}

describe("useGithubDeviceAttempt", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        posts.length = 0;
        cancels.length = 0;
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it("exchanges only when due, waits again while pending and stops once connected", async () => {
        const { attempt } = await started();

        await vi.advanceTimersByTimeAsync(4_999);
        expect(pollsSent()).toHaveLength(0);
        await vi.advanceTimersByTimeAsync(1);
        expect(pollsSent()).toHaveLength(1);
        expect(pollsSent()[0].data).toEqual({ attemptId: ATTEMPT_ID });

        pollsSent()[0].resolve({ isConnected: false, waitSeconds: 10, error: null });
        await settle();
        await vi.advanceTimersByTimeAsync(9_999);
        expect(pollsSent()).toHaveLength(1);
        await vi.advanceTimersByTimeAsync(1);
        expect(pollsSent()).toHaveLength(2);

        pollsSent()[1].resolve({ isConnected: true, waitSeconds: 0, error: null });
        await settle();
        expect(attempt.status.value).toBe("connected");
        await vi.advanceTimersByTimeAsync(60_000);
        expect(pollsSent()).toHaveLength(2);
    });

    it("shows retry on an empty or malformed reply and never polls again by itself", async () => {
        const { attempt } = await started();
        await vi.advanceTimersByTimeAsync(5_000);

        pollsSent()[0].resolve({});
        await settle();
        expect(attempt.status.value).toBe("invalid");
        await vi.advanceTimersByTimeAsync(60_000);
        expect(pollsSent()).toHaveLength(1);

        attempt.retry();
        await vi.advanceTimersByTimeAsync(0);
        expect(pollsSent()).toHaveLength(2);
        expect(attempt.status.value).toBe("waiting");
    });

    it("lets a late success after disposal change nothing", async () => {
        const { scope, attempt } = await started();
        await vi.advanceTimersByTimeAsync(5_000);

        scope.stop();
        pollsSent()[0].resolve({ isConnected: true, waitSeconds: 0, error: null });
        await settle();

        expect(attempt.status.value).toBe("waiting");
        expect(cancels).toContain(ATTEMPT_ID);
    });

    it("cancels while waiting: the timer stops and the cancel names only this attempt", async () => {
        const { attempt } = await started();

        void attempt.cancel();
        await vi.advanceTimersByTimeAsync(60_000);

        expect(pollsSent()).toHaveLength(0);
        expect(posts.filter((post) => post.url === addresses.cancel).map((post) => post.data))
            .toEqual([{ attemptId: ATTEMPT_ID }]);
        expect(attempt.status.value).toBe("ended");
    });

    it("cancelling during a retry drops the reply still on its way", async () => {
        const { attempt } = await started();
        await vi.advanceTimersByTimeAsync(5_000);
        pollsSent()[0].resolve({});
        await settle();

        attempt.retry();
        await vi.advanceTimersByTimeAsync(5_000);
        void attempt.cancel();
        pollsSent()[1].resolve({ isConnected: true, waitSeconds: 0, error: null });
        await settle();

        expect(attempt.status.value).toBe("ended");
    });

    it("ends on a refused exchange and retries the same attempt after a lost one", async () => {
        const { attempt } = await started();
        await vi.advanceTimersByTimeAsync(5_000);

        pollsSent()[0].reject(new HttpNetworkError("offline", addresses.poll));
        await settle();
        await vi.advanceTimersByTimeAsync(5_000);
        expect(pollsSent()).toHaveLength(2);
        expect(pollsSent()[1].data).toEqual({ attemptId: ATTEMPT_ID });

        pollsSent()[1].reject(responseError(403));
        await settle();
        expect(attempt.status.value).toBe("ended");
        await vi.advanceTimersByTimeAsync(60_000);
        expect(pollsSent()).toHaveLength(2);
    });

    it("shows a refused poll request as invalid input and polls no more", async () => {
        const { attempt } = await started();

        await vi.advanceTimersByTimeAsync(5_000);
        pollsSent()[0].refuse();
        await settle();

        expect(attempt.status.value).toBe("validation");
        await vi.advanceTimersByTimeAsync(60_000);
        expect(pollsSent()).toHaveLength(1);
    });

    it("refuses a third sign-in with a restart choice", async () => {
        const scope = effectScope();
        const attempt = scope.run(() => useGithubDeviceAttempt(addresses))!;

        void attempt.begin();
        posts.at(-1)!.reject(responseError(409));
        await settle();

        expect(attempt.status.value).toBe("refused");
    });

    it("decodes only the server's status contract", () => {
        expect(decodeStatus(undefined)).toBeUndefined();
        expect(decodeStatus({})).toBeUndefined();
        expect(decodeStatus({ isConnected: false, waitSeconds: 0, error: null })).toBeUndefined();
        expect(decodeStatus({ isConnected: false, waitSeconds: 1.5, error: null })).toBeUndefined();
        expect(decodeStatus({ isConnected: false, waitSeconds: 0, error: "Ended." }))
            .toEqual({ isConnected: false, waitSeconds: 0, error: "Ended." });
        expect(decodeStatus({ isConnected: false, waitSeconds: 5, error: null }))
            .toEqual({ isConnected: false, waitSeconds: 5, error: null });
    });
});
