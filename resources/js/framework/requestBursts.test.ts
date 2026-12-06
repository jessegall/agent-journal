import { describe, expect, it, vi } from "vitest";
import { RequestBurst, RequestBurstGuard, watchRequestBursts } from "./requestBursts";

const { on } = vi.hoisted(() => ({ on: vi.fn() }));
vi.mock("@inertiajs/vue3", () => ({ router: { on } }));

describe("RequestBurstGuard", () => {
    it("allows all of Inertia's first-paint deferred visits without counting them in a burst", () => {
        watchRequestBursts();
        const before = on.mock.calls[0][1];
        const url = new URL("https://journal.test/integrations/github");
        const visit = { method: "get", url, headers: {}, only: ["repositories"] };

        for (const deferredProps of [true, true, true, false]) {
            expect(before({ detail: { visit: { ...visit, deferredProps } } })).toBe(true);
        }
    });

    it("counts every request that makes a burst within the window and reports it once, naming each", () => {
        const reported: RequestBurst[] = [];
        const bursts = new RequestBurstGuard((burst) => reported.push(burst));

        const isBurst = [
            bursts.isBurst("GET /agents/1 agent", 0),
            bursts.isBurst("GET /agents/1 web.agent-tool-call", 100),
            bursts.isBurst("GET /agents/1 agent.subagents", 200),
            bursts.isBurst("GET /agents/1 shell.notifications", 210),
        ];

        expect(isBurst).toEqual([false, false, true, true]);
        expect(reported).toHaveLength(1);
        expect(reported[0].requests).toEqual([
            "GET /agents/1 agent",
            "GET /agents/1 web.agent-tool-call",
            "GET /agents/1 agent.subagents",
        ]);
    });

    it("counts and reports nothing for requests spread over more than the window", () => {
        const reported: RequestBurst[] = [];
        const bursts = new RequestBurstGuard((burst) => reported.push(burst));

        const isBurst = [
            bursts.isBurst("GET /agents/1 toolCall", 0),
            bursts.isBurst("GET /agents/1 toolCall", 300),
            bursts.isBurst("GET /agents/1 toolCall", 600),
        ];

        expect(isBurst).toEqual([false, false, false]);
        expect(reported).toEqual([]);
    });
});
