// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

type Answer = { onSuccess: (answer: unknown) => void; onNetworkError: () => void };

const reads = vi.hoisted(() => [] as { page: number; words: string }[]);
const held = vi.hoisted(() => ({ isHolding: false, answers: [] as Array<{ read: { page: number; words: string }; answer: Answer }> }));

function repositoriesFor(words: string) {
    return words === ""
        ? [{ id: "9000", fullName: "octo-owner/shop", isPrivate: true, description: "Checkout for the shop", updatedAt: null }, { id: "9001", fullName: "octo-owner/notes", isPrivate: false, description: null, updatedAt: null }]
        : [{ id: "9001", fullName: "octo-owner/notes", isPrivate: false, description: null, updatedAt: null }];
}

// The picker reads through Inertia's useHttp; this one answers from the words and page it is given, or holds the answer.
vi.mock("@inertiajs/vue3", async () => {
    const { reactive } = await import("vue");

    return {
        useHttp: (data: { page: number; words: string }) => {
            const reading = reactive({
                ...data,
                processing: false,
                cancel: () => undefined,
                transform: () => reading,
                get: (_url: string, options: Answer) => {
                    const read = { page: reading.page, words: reading.words };
                    reads.push(read);
                    if (held.isHolding) {
                        held.answers.push({ read, answer: options });
                        return Promise.resolve();
                    }
                    options.onSuccess({ repositories: repositoriesFor(read.words), words: read.words, page: read.page, hasNextPage: read.words === "", nextPage: read.words === "" ? read.page + 1 : null });

                    return Promise.resolve();
                },
            });

            return reading;
        },
    };
});

const { default: RepositoryPicker } = await import("./RepositoryPicker.vue");

function listed(view: ReturnType<typeof mount>): string[] {
    return view.findAll("[data-repository]").map((row) => row.attributes("data-repository") ?? "");
}

beforeEach(() => {
    reads.length = 0;
    held.isHolding = false;
    held.answers.length = 0;
});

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
            unobserve() {}
            disconnect() {}
        });

        const view = mount(RepositoryPicker, { props: { modelValue: null } });
        await flushPromises();

        visible?.([{ isIntersecting: true } as IntersectionObserverEntry], {} as IntersectionObserver);
        await flushPromises();
        expect(reads.at(-1)).toEqual({ page: 2, words: "" });
        expect(listed(view)).toEqual(["octo-owner/shop", "octo-owner/notes"]);

        view.getComponent({ name: "SearchField" }).vm.$emit("search", "notes");
        await flushPromises();
        expect(reads.at(-1)).toEqual({ page: 1, words: "notes" });
        expect(listed(view)).toEqual(["octo-owner/notes"]);
    });

    it("starts again on a new search and never appends the reply of the old one", async () => {
        held.isHolding = true;
        const view = mount(RepositoryPicker, { props: { modelValue: null } });
        await flushPromises();

        view.getComponent({ name: "SearchField" }).vm.$emit("search", "notes");
        await flushPromises();
        const [first, second] = held.answers;
        second.answer.onSuccess({ repositories: repositoriesFor("notes"), words: "notes", page: 1, hasNextPage: false, nextPage: null });
        first.answer.onSuccess({ repositories: repositoriesFor(""), words: "", page: 1, hasNextPage: true, nextPage: 2 });
        await flushPromises();

        expect(listed(view)).toEqual(["octo-owner/notes"]);
    });

    it("reads a failed page again from the same page and words", async () => {
        held.isHolding = true;
        const view = mount(RepositoryPicker, { props: { modelValue: null } });
        await flushPromises();

        held.answers[0].answer.onNetworkError();
        await flushPromises();
        await view.get("[data-repositories-unreadable] button").trigger("click");

        expect(reads).toEqual([{ page: 1, words: "" }, { page: 1, words: "" }]);
    });
});
