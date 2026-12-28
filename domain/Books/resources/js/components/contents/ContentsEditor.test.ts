// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import type { EditedContentsData } from "@generated/types/books";

const post = vi.fn();
const visit = vi.fn();

vi.mock("@inertiajs/vue3", async () => ({
    ...(await (await import("@shared/testing/inertiaPage")).standInInertia()),
    router: { visit, on: () => () => undefined, reload: vi.fn() },
    useForm: () => ({
        transform: (values: () => object) => ({
            post: (href: string, options: object) => post(href, values(), options),
        }),
    }),
}));

const { default: ContentsEditor } = await import("./ContentsEditor.vue");
const { hosted } = await import("@shared/testing/pageActionHost");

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

const CHAPTER = {
    id: "c2",
    title: "Bookings",
    renameHref: "/rename",
    moveHref: "/move",
    addPageHref: "/add",
    pages: [],
    delete: {
        label: "Delete",
        href: "/actions/DeleteBookChapterCommand/b1?chapter=c2",
        method: "post",
        dialog: null,
        confirm: "Delete Bookings?",
        only: ["contents"],
    },
} as unknown as EditedContentsData["chapters"][number];

beforeEach(() => {
    post.mockClear();
    visit.mockClear();
});

it("asks before it deletes a chapter, and offers no other way back than the list of what was deleted", async () => {
    const editor = mount(hosted(ContentsEditor), {
        props: { editedContents: { ...CONTENTS, chapters: [CHAPTER], deleted: [] } },
        global: { stubs: { teleport: true } },
    });

    editor.getComponent({ name: "ContentsRow" }).vm.$emit("remove");
    await nextTick();

    expect(visit).not.toHaveBeenCalled();
    expect(editor.text()).toContain("Delete Bookings?");

    await editor.get("[data-action-confirm]").trigger("click");

    expect(visit).toHaveBeenCalledExactlyOnceWith(CHAPTER.delete.href, expect.objectContaining({ method: "post" }));
});

it("lists what was deleted under one line, and puts it back", async () => {
    const editor = mount(hosted(ContentsEditor), { props: { editedContents: CONTENTS } });
    const fold = editor.get("[data-deleted-entries] button");

    expect(fold.attributes("aria-expanded")).toBe("false");

    await fold.trigger("click");
    await editor.get("[data-deleted-entry] button").trigger("click");

    expect(fold.attributes("aria-expanded")).toBe("true");
    expect(post).toHaveBeenCalledWith(CONTENTS.deleted[0].putBackHref, {}, expect.anything());
});

it("has no such line when nothing was deleted", () => {
    const editor = mount(hosted(ContentsEditor), { props: { editedContents: { ...CONTENTS, deleted: [] } } });

    expect(editor.find("[data-deleted-entries]").exists()).toBe(false);
});
