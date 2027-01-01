// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, ref, type Ref } from "vue";

const reads: { only: string[]; data: Record<string, string> }[] = [];

vi.mock("@inertiajs/vue3", () => ({ router: { reload: (visit: (typeof reads)[number]) => reads.push(visit) } }));

const { CHOICE_SEARCH_DEBOUNCE_MS, useChoiceSearch } = await import("./choiceSearch");

function mountSearch(answered: Ref<string | null>): Ref<string> {
    let words!: Ref<string>;

    mount(
        defineComponent({
            setup() {
                words = useChoiceSearch("profile", "skillSearch", () => answered.value);

                return () => h("div");
            },
        }),
    );

    return words;
}

async function settle(): Promise<void> {
    await nextTick();
    vi.advanceTimersByTime(CHOICE_SEARCH_DEBOUNCE_MS);
    await nextTick();
}

describe("the search of a menu of choices", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        reads.length = 0;
    });

    afterEach(() => vi.useRealTimers());

    it("asks the server for the choices the words find, once the typing stops", async () => {
        const words = mountSearch(ref(null));

        words.value = "dep";
        await nextTick();
        words.value = "depl";
        await settle();

        expect(reads.map((read) => [read.only, read.data])).toEqual([[["profile"], { skillSearch: "depl" }]]);
    });

    it("asks again when the page reads the choices without the words", async () => {
        const answered = ref<string | null>(null);
        const words = mountSearch(answered);

        words.value = "depl";
        await settle();
        answered.value = "depl";
        await nextTick();
        answered.value = null;
        await nextTick();

        expect(reads).toHaveLength(2);
    });
});
