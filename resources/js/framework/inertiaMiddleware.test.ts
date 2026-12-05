import { describe, expect, it, vi } from "vitest";

const sentVisits: unknown[][] = [];
const sentPrefetches: unknown[][] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: {
        visit: (...visit: unknown[]) => sentVisits.push(visit),
        prefetch: (...prefetch: unknown[]) => sentPrefetches.push(prefetch),
    },
}));

const { router } = await import("@inertiajs/vue3");
const { registerInertiaMiddleware } = await import("./inertiaMiddleware");

describe("registerInertiaMiddleware", () => {
    it("runs every registered middleware in order on a visit and a prefetch before Inertia's own", () => {
        registerInertiaMiddleware((_target, options) => ({ ...options, only: ["activity"] }));
        registerInertiaMiddleware((target, options) => ({ ...options, data: { from: String(target) } }));

        router.visit("/agents/7/activity", { preserveScroll: true });
        router.prefetch("/agents/7/activity", {}, { cacheFor: 1000 });

        expect(sentVisits).toEqual([
            ["/agents/7/activity", { preserveScroll: true, only: ["activity"], data: { from: "/agents/7/activity" } }],
        ]);
        expect(sentPrefetches).toEqual([
            ["/agents/7/activity", { only: ["activity"], data: { from: "/agents/7/activity" } }, { cacheFor: 1000 }],
        ]);
    });
});
