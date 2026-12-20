import { describe, expect, it, vi } from "vitest";
import { RequestBurst, RequestBurstGuard, RequestBurstMiddleware } from "./requestBursts";
import { useRouterMiddleware } from "./routerMiddleware";

const { on } = vi.hoisted(() => ({ on: vi.fn() }));
vi.mock("@inertiajs/vue3", () => ({ router: { on } }));

describe("RequestBurstGuard", () => {
    it("allows all of Inertia's first-paint deferred visits without counting them in a burst", () => {
        useRouterMiddleware([new RequestBurstMiddleware()]);
        const before = on.mock.calls[0][1];
        const url = new URL("https://journal.test/links/github");
        const visit = { method: "get", url, headers: {}, only: ["repositories"] };

        for (const deferredProps of [true, true, true, false]) {
            expect(before({ detail: { visit: { ...visit, deferredProps } } })).not.toBe(false);
        }
    });

    it("lets different requests start together and reports the same request started again within the window once", () => {
        const reported: RequestBurst[] = [];
        const bursts = new RequestBurstGuard((burst) => reported.push(burst));

        const isBurst = [
            bursts.isBurst("GET /agents/1 agent", 0),
            bursts.isBurst("GET /agents/1 web.agent-tool-call", 10),
            bursts.isBurst("GET /agents/1 agent.subagents", 20),
            bursts.isBurst("GET /agents/1 agent", 50),
            bursts.isBurst("GET /agents/1 agent", 60),
        ];

        expect(isBurst).toEqual([false, false, false, true, true]);
        expect(reported).toHaveLength(1);
        expect(reported[0].requests).toEqual(["GET /agents/1 agent", "GET /agents/1 agent"]);
    });

    it("counts and reports nothing for the same request started again after the window", () => {
        const reported: RequestBurst[] = [];
        const bursts = new RequestBurstGuard((burst) => reported.push(burst));

        const isBurst = [
            bursts.isBurst("GET /agents/1 toolCall", 0),
            bursts.isBurst("GET /agents/1 toolCall", 150),
            bursts.isBurst("GET /agents/1 toolCall", 300),
        ];

        expect(isBurst).toEqual([false, false, false]);
        expect(reported).toEqual([]);
    });
});
