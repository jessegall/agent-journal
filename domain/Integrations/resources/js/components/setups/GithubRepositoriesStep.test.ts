// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

type Reload = { data: { words: string }; onCancelToken: (token: { cancel: () => void }) => void };

const reloads: Reload[] = [];
const posts: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {}, url: "/" }),
    useForm: (values: Record<string, string>) => ({
        ...values,
        post: (href: string, options: { onSuccess: () => void }) => {
            posts.push(href);
            options.onSuccess();
        },
    }),
    router: { reload: (options: Reload) => reloads.push(options), visit: vi.fn() },
    Deferred: defineComponent({
        setup:
            (_, { slots }) =>
            () =>
                h("div", slots.default?.()),
    }),
}));

vi.mock("@shared/usePageError", () => ({ usePageError: () => ({ value: null }) }));

const channel = vi.hoisted(() => ({
    subscription: { subscribed: false },
    heard: null as null | (() => void),
    subscribed(then: () => void) {
        this.heard = then;
    },
}));

vi.mock("@shared/echo", () => ({
    journalEcho: () => ({ connector: { channels: { "private-journal.user.1": channel } } }),
}));

const { default: GithubRepositoriesStep } = await import("./GithubRepositoriesStep.vue");

const picking = {
    picking: { href: "/pick", checkingLabel: "Checking", tokenLabel: "Use a token", tokenStep: {} },
    check: { status: "none", repository: "", failure: "", nextStep: {} },
} as unknown as Pick<InstanceType<typeof GithubRepositoriesStep>["$props"], "picking" | "check">;

describe("GithubRepositoriesStep", () => {
    it("cancels the search a newer one replaces, so only the newest listing arrives", () => {
        const view = mount(GithubRepositoriesStep, {
            props: {
                layout: {
                    title: "Repositories",
                    line: "",
                    options: [],
                    isCentred: false,
                    isWide: false,
                    isFinished: false,
                } as never,
                picker: { searchLabel: "Search", loadingText: "", tryAgainLabel: "", noMatchText: "" } as never,
                ...picking,
            },
        });
        const cancel = vi.fn();
        const search = view.findComponent({ name: "SearchField" });

        search.vm.$emit("search", "so");
        reloads.at(-1)?.onCancelToken({ cancel });
        search.vm.$emit("search", "sock");

        expect(cancel).toHaveBeenCalledOnce();
        expect(reloads.map((reload) => reload.data.words)).toEqual(["", "so", "sock"]);
    });

    it("asks again once the tab listens, for a list that came before it did", async () => {
        vi.useFakeTimers();
        reloads.length = 0;
        mount(GithubRepositoriesStep, {
            props: {
                layout: { title: "Repositories", line: "", options: [] } as never,
                picker: { searchLabel: "Search", loadingText: "", tryAgainLabel: "", noMatchText: "" } as never,
                ...picking,
                listing: { repositories: [], isPending: true, failure: null, note: null },
            },
        });
        vi.runAllTimers();
        const before = reloads.length;

        channel.heard?.();

        expect(reloads).toHaveLength(before + 1);
        vi.useRealTimers();
    });

    it("checks the repository it was opened on, and says why it was refused", async () => {
        reloads.length = 0;
        const view = mount(GithubRepositoriesStep, {
            props: {
                layout: { title: "Repositories", line: "", options: [] } as never,
                picker: { searchLabel: "Search", loadingText: "", tryAgainLabel: "", noMatchText: "" } as never,
                ...picking,
                asked: "acme/shop",
            },
        });

        expect(posts).toEqual(["/pick"]);

        (reloads.at(-1) as unknown as { onSuccess: () => void }).onSuccess();
        await view.setProps({
            check: { status: "refused", repository: "acme/shop", failure: "No access", nextStep: {} } as never,
        });

        expect(view.find("[data-access-refused]").text()).toContain("No access");
    });
});
