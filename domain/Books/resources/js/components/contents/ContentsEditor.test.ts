// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import type { EditedContentsData } from "@generated/types/books";

const post = vi.fn();

vi.mock("@inertiajs/vue3", async () => ({
    ...(await (await import("@shared/testing/inertiaPage")).standInInertia()),
    router: { post, reload: vi.fn() },
}));

const { default: ContentsEditor } = await import("./ContentsEditor.vue");

const CONTENTS: EditedContentsData = {
    chapters: [],
    addChapterHref: "/actions/CreateBookChapterCommand/b1",
    deleted: [
        {
            id: "c1",
            title: "Workbench",
            detail: "Chapter",
            name: "Wren",
            time: "2026-12-25T10:00:00+00:00",
            putBackHref: "/actions/PutBackBookChapterCommand/b1?chapter=c1",
        },
    ],
};

beforeEach(() => post.mockClear());

it("lists what was deleted under one line, and puts it back", async () => {
    const editor = mount(ContentsEditor, { props: { editedContents: CONTENTS } });
    const fold = editor.get("[data-deleted-entries] button");

    expect(fold.attributes("aria-expanded")).toBe("false");

    await fold.trigger("click");
    await editor.get("[data-deleted-entry] button").trigger("click");

    expect(fold.attributes("aria-expanded")).toBe("true");
    expect(post).toHaveBeenCalledWith(CONTENTS.deleted[0].putBackHref, {}, expect.anything());
});

it("has no such line when nothing was deleted", () => {
    const editor = mount(ContentsEditor, { props: { editedContents: { ...CONTENTS, deleted: [] } } });

    expect(editor.find("[data-deleted-entries]").exists()).toBe(false);
});
