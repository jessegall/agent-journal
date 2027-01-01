// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { TriggerInputData } from "@generated/types/core";
import ConditionFields from "./ConditionFields.vue";

const post = vi.fn();

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    useHttp: () => ({ cancel: vi.fn(), transform: (values: () => unknown) => ({ post: () => post(values()) }) }),
}));

const WORDS = {
    name: "words",
    label: "Words",
    type: "words",
    choices: [],
    isList: true,
    isCode: false,
    hasPlurals: true,
} as unknown as TriggerInputData;

const open = () =>
    mount(ConditionFields, { props: { eventKey: "task.given", inputs: [WORDS], condition: { words: ["memo"] } } });

describe("the fields of an event with words", () => {
    beforeEach(() => {
        post.mockReset();
        post.mockImplementation(({ words }: { words: string[] }) =>
            Promise.resolve({ plurals: words.map((word) => ({ word, forms: [word, `${word}s`] })) }),
        );
    });

    it("reads no forms while they are folded away", async () => {
        const fields = open();

        await fields.find("input").setValue("voice");
        await fields.find("input").trigger("keydown", { key: "Enter" });

        expect(post).not.toHaveBeenCalled();
    });

    it("shows the forms of the words as they stand, also after one is added", async () => {
        const fields = open();

        await fields.find("[data-trigger-plurals]").trigger("click");
        await flushPromises();

        expect(fields.text()).toContain("memo, memos");

        await fields.find("input").setValue("voice");
        await fields.find("input").trigger("keydown", { key: "Enter" });
        await flushPromises();

        expect(post).toHaveBeenLastCalledWith({ words: ["memo", "voice"] });
        expect(fields.text()).toContain("memo, memos, voice, voices");
    });
});
