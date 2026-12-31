// @vitest-environment happy-dom
import { mount, flushPromises } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, ref, type Ref } from "vue";
import type { EditorTextData } from "@generated/types/core";
import { useTextSaving } from "./useTextSaving";

interface Visit {
    href: string;
    values: Record<string, unknown>;
    options: Record<string, (() => unknown) | undefined>;
}

const visits: Visit[] = vi.hoisted(() => []);
const leavings: { href: string; values: Record<string, unknown> }[] = vi.hoisted(() => []);

vi.mock("@inertiajs/vue3", () => ({
    router: {
        post: (href: string, values: Visit["values"], options: Visit["options"]) =>
            visits.push({ href, values, options }),
        reload: (options: { onSuccess: () => void }) => options.onSuccess(),
    },
    useHttp: () => {
        let give = (): Record<string, unknown> => ({});

        return {
            transform(values: typeof give) {
                give = values;

                return this;
            },
            post: (href: string) => leavings.push({ href, values: give() }),
        };
    },
}));

function textOf(body: string, textVersion: number): EditorTextData {
    return { title: "Garden", titleName: "title", body, textVersion } as EditorTextData;
}

function open(text: Ref<EditorTextData>) {
    let saving!: ReturnType<typeof useTextSaving>;
    const page = mount(
        defineComponent({
            setup() {
                saving = useTextSaving(
                    () => text.value,
                    () => ({ key: "one", saveHref: "/save" }),
                );

                return () => null;
            },
        }),
    );

    return { page, saving };
}

async function answer(text: Ref<EditorTextData>, stored: EditorTextData): Promise<void> {
    const visit = visits.at(-1);

    text.value = stored;
    visit?.options.onSuccess?.();
    visit?.options.onFinish?.();
    await flushPromises();
}

describe("useTextSaving", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        visits.length = 0;
        leavings.length = 0;
    });

    afterEach(() => vi.useRealTimers());

    it("saves once, a second after the last key", async () => {
        const text = ref(textOf("First.", 1));
        const { saving } = open(text);

        saving.body.value = "First. Second.";
        await flushPromises();
        expect(visits).toHaveLength(0);

        vi.advanceTimersByTime(1000);
        expect(visits.map((visit) => visit.values.body)).toEqual(["First. Second."]);

        await answer(text, textOf("First. Second.", 2));
        vi.advanceTimersByTime(5000);
        expect(visits).toHaveLength(1);
        expect(saving.state.value).toBe("saved");
    });

    it("sees that its words were not saved from the text that comes back, also without a message", async () => {
        const text = ref(textOf("First.", 1));
        const { saving } = open(text);

        saving.body.value = "First. Mine.";
        await flushPromises();
        vi.advanceTimersByTime(1000);
        await answer(text, textOf("First. Theirs.", 2));
        vi.advanceTimersByTime(5000);

        expect(saving.state.value).toBe("changed");
        expect(saving.body.value).toBe("First. Mine.");
        expect(visits).toHaveLength(1);
    });

    it("follows somebody else while nothing is typed", async () => {
        const text = ref(textOf("First.", 1));
        const { saving } = open(text);

        text.value = textOf("First. Theirs.", 2);
        await flushPromises();

        expect(saving.body.value).toBe("First. Theirs.");
        expect(saving.state.value).toBe("saved");
    });

    it("keeps both texts in the history, whichever is chosen", async () => {
        const text = ref(textOf("First.", 1));
        const { saving } = open(text);

        saving.body.value = "Mine.";
        await flushPromises();
        text.value = textOf("Theirs.", 2);
        await flushPromises();
        expect(saving.state.value).toBe("changed");

        saving.loadSaved();
        await answer(text, textOf("Mine.", 3));
        await answer(text, textOf("Theirs.", 4));

        expect(visits.map((visit) => [visit.values.body, visit.values.isNewRevision])).toEqual([
            ["Mine.", true],
            ["Theirs.", true],
        ]);
        expect(saving.body.value).toBe("Theirs.");
        expect(saving.state.value).toBe("saved");
    });

    it("saves what is typed when the page is left", async () => {
        const { page, saving } = open(ref(textOf("First.", 1)));

        saving.body.value = "Last words.";
        await flushPromises();
        page.unmount();

        expect(leavings).toEqual([{ href: "/save", values: { title: "Garden", body: "Last words.", textVersion: 1 } }]);
    });

    it("says so when the save does not reach the journal, and keeps the words", async () => {
        const { saving } = open(ref(textOf("First.", 1)));

        saving.body.value = "Offline.";
        await flushPromises();
        vi.advanceTimersByTime(1000);
        visits[0].options.onNetworkError?.();
        visits[0].options.onFinish?.();

        expect(saving.state.value).toBe("failed");
        expect(saving.body.value).toBe("Offline.");

        saving.save();
        expect(visits).toHaveLength(2);
    });
});
