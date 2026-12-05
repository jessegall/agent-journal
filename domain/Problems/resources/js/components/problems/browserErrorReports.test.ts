import { nextTick } from "vue";
import { describe, expect, it, vi } from "vitest";

const posts: Array<{ url: string; data: unknown; options: Record<string, unknown> }> = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { post: (url: string, data: unknown, options: Record<string, unknown>) => posts.push({ url, data, options }) },
}));
vi.mock("@generated/routes/problems", () => ({ browserErrors: { url: () => "/problems/browser-errors" } }));

const { recordBrowserProblem } = await import("@shared/browserProblems");
const { reportBrowserErrors } = await import("./browserErrorReports");

describe("reporting browser errors", () => {
    it("sends each error once in one request per change, the ones raised before too, beside the running visit", async () => {
        recordBrowserProblem({ message: "TypeError: x is undefined", source: "app.ts:12" });
        const stop = reportBrowserErrors();

        recordBrowserProblem({ message: "TypeError: y is undefined", source: "app.ts:40" });
        recordBrowserProblem({ message: "TypeError: x is undefined", source: "app.ts:12" });
        await nextTick();
        stop();

        expect(posts.map((post) => post.data)).toEqual([
            { errors: [{ message: "TypeError: x is undefined", source: "app.ts:12" }] },
            { errors: [{ message: "TypeError: y is undefined", source: "app.ts:40" }] },
        ]);
        expect(posts[0]).toMatchObject({
            url: "/problems/browser-errors",
            options: { async: true, only: ["problemSummary"] },
        });
    });
});
