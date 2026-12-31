// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h, nextTick, ref } from "vue";
import { describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";
import type { ShownRecord } from "@components/reader/shownRecord";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell } }),
}));

const { default: RecordActions } = await import("@components/reader/RecordActions.vue");
const { provideReaderPart, usePartAsked } = await import("@components/reader/readerPart");

const comment = { key: "notes.comment", label: "Comment", options: [], isDangerous: false };
const edit = { key: "notes.edit", label: "Edit", options: [], isDangerous: false };

const reader = {
    sectionPart: { actionKey: "notes.comment" },
    leadingActions: [comment, edit],
} as unknown as ShownRecord;

describe("RecordActions", () => {
    it("opens the list the reader holds for the action it stands in for", async () => {
        const shown = vi.fn();

        const List = defineComponent(() => {
            const place = ref<HTMLElement | null>(null);

            usePartAsked(place, shown);

            return () => h("div", { ref: place }, "list");
        });

        const Page = defineComponent(() => {
            provideReaderPart();

            return () => [h(RecordActions, { reader }), h(List)];
        });

        vi.spyOn(Element.prototype, "getClientRects").mockReturnValue([new DOMRect()] as unknown as DOMRectList);

        const view = mount(hosted(Page), { attachTo: document.body });

        await view.get("[data-reader-part-action]").trigger("click");
        await nextTick();

        expect(shown).toHaveBeenCalledExactlyOnceWith({ isWriting: true });
        expect(view.findAll("[data-page-action]")).toHaveLength(1);
        vi.restoreAllMocks();
    });

    it("leaves a button only its icon in a narrow header, with its name still read out", () => {
        const code = { label: "Code", icon: "code", options: [], isDangerous: false, isIconWhenNarrow: true };
        const header = { leadingActions: [code, edit] } as unknown as ShownRecord;

        const view = mount(hosted(defineComponent(() => () => h(RecordActions, { reader: header }))));
        const [first, second] = view.findAll("[data-page-action] span.truncate");

        expect(first.text()).toBe("Code");
        expect(first.classes()).toContain("@max-md:sr-only");
        expect(second.classes()).not.toContain("@max-md:sr-only");
    });
});
