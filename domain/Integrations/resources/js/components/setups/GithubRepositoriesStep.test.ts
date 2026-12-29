// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

type Reload = { data: { words: string }; onCancelToken: (token: { cancel: () => void }) => void };

const reloads: Reload[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {}, url: "/" }),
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
                previewStep: { href: "/preview", dialog: null },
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
                previewStep: { href: "/preview", dialog: null },
                listing: { repositories: [], isPending: true, failure: null, note: null },
            },
        });
        vi.runAllTimers();
        const before = reloads.length;

        channel.heard?.();

        expect(reloads).toHaveLength(before + 1);
        vi.useRealTimers();
    });
});
