// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

type Outcome = { onAccepted: () => void; onFinish: () => void };
const posts: Array<{ url: string; body: Record<string, unknown>; outcome: Outcome }> = [];

vi.mock("@library/keyedPost", () => ({
    keyedPost: (url: string, body: Record<string, unknown>, _key: string, outcome: Outcome) =>
        posts.push({ url, body, outcome }),
}));
vi.mock("@library/sessionStarts", () => ({
    approveDispatch: { url: (id: string) => `/agents/dispatches/${id}/approve` },
    refuseDispatch: { url: (id: string) => `/agents/dispatches/${id}/decline` },
}));

const { default: DispatchApprovalCard } = await import("./DispatchApprovalCard.vue");

const request = {
    id: "dispatch-1",
    digest: "d".repeat(64),
    helperName: "Worker 5",
    project: "shop",
    machine: "Owner laptop",
    mode: "worktree" as const,
    access: "reads and writes",
    work: "Fix the checkout.",
};

describe("the approval for another project", () => {
    it("names the helper, its project on its machine, its files and access, and approves exactly what it shows", async () => {
        posts.length = 0;
        const card = mount(DispatchApprovalCard, { props: { request } });

        expect(card.get("[data-dispatch-summary]").text()).toBe(
            "Worker 5 · shop on Owner laptop · its own Git worktree · reads and writes",
        );
        await card.get("[data-dispatch-approve]").trigger("click");
        posts[0].outcome.onAccepted();

        expect(posts[0]).toMatchObject({
            url: "/agents/dispatches/dispatch-1/approve",
            body: { digest: request.digest },
        });
        expect(card.emitted("decided")?.[0]).toEqual(["approved"]);
    });

    it("declines through its own route", async () => {
        posts.length = 0;
        const card = mount(DispatchApprovalCard, { props: { request } });

        await card.get("[data-dispatch-decline]").trigger("click");

        expect(posts[0].url).toBe("/agents/dispatches/dispatch-1/decline");
    });
});
