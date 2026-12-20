// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from "vitest";

type Listener = (event: { detail: Record<string, unknown> }) => boolean | void;

const listeners = vi.hoisted(() => new Map<string, Listener[]>());
const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({
    router: {
        on: (name: string, listener: Listener) => listeners.set(name, [...(listeners.get(name) ?? []), listener]),
        visit: (...given: unknown[]) => visit(...given),
    },
    http: { onRequest: () => undefined },
}));

const { MaintenanceWaitMiddleware } = await import("./maintenanceWait");
const { useRouterMiddleware } = await import("./routerMiddleware");

useRouterMiddleware([new MaintenanceWaitMiddleware()]);

const SAVE = { id: "v1", url: "/notes", method: "post", data: { body: "Hi" }, only: [], except: [], headers: {} };

function answer(status: number, headers: Record<string, string> = { "retry-after": "1" }): boolean | void {
    const response = { status, headers };

    return listeners.get("httpException")?.map((listener) => listener({ detail: { response } }))[0];
}

function finish(): void {
    listeners.get("finish")?.forEach((listener) => listener({ detail: { visit: SAVE } }));
}

afterEach(() => {
    vi.useRealTimers();
    visit.mockReset();
});

describe("maintenance wait", () => {
    it("shows no pop-up for an answer the update held, and sends the request again a second later", () => {
        vi.useFakeTimers();

        expect(answer(503)).toBe(false);

        finish();
        vi.advanceTimersByTime(1000);

        expect(visit).toHaveBeenCalledWith("/notes", expect.objectContaining({ method: "post", data: { body: "Hi" } }));
    });

    it("never sends a request again that came back without a Retry-After, such as a sign-in", () => {
        vi.useFakeTimers();

        expect(answer(503, {})).toBe(true);

        finish();
        vi.advanceTimersByTime(1000);

        expect(visit).not.toHaveBeenCalled();
    });

    it("leaves any other failure to the usual pop-up", () => {
        expect(answer(500)).toBe(true);

        finish();

        expect(visit).not.toHaveBeenCalled();
    });
});
