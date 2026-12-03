// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

const calls = vi.hoisted(() => ({ posts: [] as string[], polls: 0 }));

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: object) => ({ ...data, errors: {}, processing: false, post: () => undefined, reset: () => undefined }),
    useHttp: () => ({
        processing: false,
        post: (url: string, options: { onSuccess: (line: unknown) => void }) => {
            calls.posts.push(url);
            options.onSuccess({ codeLine: "curl -fsSL https://journal.test/integrations/github/code.sh | sh", expiresAt: "2026-12-03T14:23:00Z" });

            return Promise.resolve();
        },
    }),
    usePoll: () => ({ start: () => (calls.polls += 1), stop: () => undefined, polling: false }),
}));

const { default: AccountConnectChoices } = await import("./AccountConnectChoices.vue");

const props = {
    service: "GitHub",
    tokenAddress: "/integrations/github/token",
    handoverAddress: "/integrations/github/handovers",
    reloadOnly: ["githubAccount"],
};

describe("AccountConnectChoices", () => {
    it("offers a token and the CLI, and opens the token field for the token", async () => {
        const view = mount(AccountConnectChoices, { props });

        expect(view.findAll("[data-option]").map((option) => option.attributes("data-option"))).toEqual(["token", "cli"]);
        await view.get("[data-option='token']").trigger("click");

        expect(view.find("[data-secret-token-form] input[type='password']").exists()).toBe(true);
        await view.get("[data-account-connect-back]").trigger("click");
        expect(view.find("[data-option='cli']").exists()).toBe(true);
    });

    it("makes the CLI line, shows it masked, and watches for the account while it waits", async () => {
        const view = mount(AccountConnectChoices, { props });

        await view.get("[data-option='cli']").trigger("click");
        await flushPromises();

        expect(calls.posts).toEqual(["/integrations/github/handovers"]);
        expect(view.find("[data-one-time-command]").exists()).toBe(true);
        expect(view.html()).not.toContain("code.sh");
        expect(calls.polls).toBe(1);
    });
});
