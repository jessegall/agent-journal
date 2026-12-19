// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h, reactive } from "vue";

type Reload = { only: string[]; data: { words?: string }; onCancelToken: (token: { cancel: () => void }) => void };

const page = reactive<{ props: Record<string, unknown> }>({ props: {} });
const reloads: Reload[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: { reload: (options: Reload) => reloads.push(options) },
}));

const { useFolderPicker } = await import("./useFolderPicker");

function mountPicker() {
    let picker!: ReturnType<typeof useFolderPicker>;
    mount(
        defineComponent(() => {
            picker = useFolderPicker();

            return () => h("div");
        }),
    );

    return picker;
}

const matched = { words: "code", folders: ["/a/code"], label: "1 folder", noMatchText: "None", failure: null };

describe("useFolderPicker", () => {
    it("lists only the matches that answer the words searched for now", () => {
        const picker = mountPicker();

        picker.search("code");
        page.props = { folderMatches: { ...matched, words: "cod" } };
        expect(picker.matches.value).toBeNull();

        page.props = { folderMatches: matched };
        expect(picker.matches.value).toEqual(["/a/code"]);
    });

    it("shows why the machine could not search instead of no matches", () => {
        const picker = mountPicker();

        picker.search("code");
        page.props = { folderMatches: { ...matched, folders: [], failure: "The machine cannot be reached." } };

        expect(picker.matches.value).toEqual([]);
        expect(picker.noMatchText.value).toBe("The machine cannot be reached.");
    });

    it("cancels the search a newer one replaces, and the search of a reopened picker", () => {
        const picker = mountPicker();
        const cancel = vi.fn();

        picker.search("co");
        reloads.at(-1)?.onCancelToken({ cancel });
        picker.search("code");
        expect(cancel).toHaveBeenCalledOnce();

        reloads.at(-1)?.onCancelToken({ cancel });
        picker.open();
        expect(cancel).toHaveBeenCalledTimes(2);
        expect(picker.matches.value).toBeNull();
    });
});
