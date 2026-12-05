// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

const reads = vi.hoisted(() => [] as { page: number; words: string }[]);

vi.mock("@shared/loaders", () => ({
    connectionsGithubRepositories: { key: "connections.github-repositories" },
    LoaderCancelled: class extends Error {},
    load: (_loader: unknown, input: { page: number; words: string }) => {
        reads.push(input);
        const repositories = input.words === ""
            ? [{ id: "9000", fullName: "octo-owner/shop", isPrivate: true, description: "Checkout for the shop", updatedAt: null }, { id: "9001", fullName: "octo-owner/notes", isPrivate: false, description: null, updatedAt: null }]
            : [{ id: "9001", fullName: "octo-owner/notes", isPrivate: false, description: null, updatedAt: null }];

        return Promise.resolve({ status: "ok", value: { repositories, words: input.words, page: input.page, hasNextPage: input.words === "" } });
    },
}));

const { default: RepositoryPicker } = await import("./RepositoryPicker.vue");

afterEach(() => vi.unstubAllGlobals());

describe("RepositoryPicker", () => {
    it("lists the repositories, marks the private ones, and picks one", async () => {
        const view = mount(RepositoryPicker, { props: { modelValue: null } });
        await flushPromises();

        const shop = view.get("[data-repository='octo-owner/shop']");
        expect(shop.find('[aria-label="Private repository"]').exists()).toBe(true);
        expect(shop.text()).toContain("Checkout for the shop");
        await view.get("[data-repository='octo-owner/notes']").trigger("click");

        expect(view.emitted<[{ fullName: string }]>("update:modelValue")?.[0]?.[0].fullName).toBe("octo-owner/notes");
    });

    it("searches all of them from the first page, and reads on at the list's bottom", async () => {
        let visible: IntersectionObserverCallback | undefined;
        vi.stubGlobal("IntersectionObserver", class {
            constructor(callback: IntersectionObserverCallback) { visible = callback; }
            observe() {}
            disconnect() {}
        });

        const view = mount(RepositoryPicker, { props: { modelValue: null } });
        await flushPromises();

        visible?.([{ isIntersecting: true } as IntersectionObserverEntry], {} as IntersectionObserver);
        await flushPromises();
        expect(reads.at(-1)).toEqual({ page: 2, words: "" });

        view.getComponent({ name: "SearchField" }).vm.$emit("search", "notes");
        await flushPromises();
        expect(reads.at(-1)).toEqual({ page: 1, words: "notes" });
        expect(view.findAll("[data-repository]").map((row) => row.attributes("data-repository"))).toEqual(["octo-owner/notes"]);
    });
});
