// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { reactive } from "vue";
import { beforeEach, expect, it, vi } from "vitest";
import type { BookPageDeletionData } from "@generated/types/books";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
    useForm: () => reactive({ processing: false, post }),
}));

const { default: GonePage } = await import("./GonePage.vue");

const DELETION: BookPageDeletionData = {
    name: "Ada",
    time: "2026-12-25T10:00:00.000000Z",
    putBackHref: "/actions/PutBackBookPageCommand/p1",
    nearPages: [],
};

beforeEach(() => post.mockClear());

it("puts a deleted page back for somebody who opens its address later", async () => {
    const page = mount(GonePage, { props: { deletion: DELETION, bookHref: "/books/b1" } });

    await page.get("[data-put-back]").trigger("click");

    expect(post).toHaveBeenCalledWith(DELETION.putBackHref, { preserveState: true, preserveScroll: true });
});

it("leads to the contents of the book too", () => {
    const page = mount(GonePage, { props: { deletion: DELETION, bookHref: "/books/b1" } });

    expect(page.find('a[href="/books/b1"]').exists()).toBe(true);
});
