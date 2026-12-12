// @vitest-environment happy-dom
import { router } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import FileItem from "./FileItem.vue";
import type { FileListItemData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<object>()),
    router: { post: vi.fn() },
}));

const item: FileListItemData = {
    key: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    label: "diagram.png",
    line: "Given in a chat · 12 KB",
    href: "/chats/a/uploads/b",
    icon: "file",
    mark: null,
    markLabel: null,
    hasActions: false,
    shareHref: "/chats/a/uploads/b/share",
    shareLabel: "Move to shared",
};

it("moves a file not shared yet to the shared folder", async () => {
    const row = mount(FileItem, { props: { item } });

    await row.find("[data-file-share]").trigger("click");

    expect(router.post).toHaveBeenCalledWith("/chats/a/uploads/b/share", {}, expect.anything());
});

it("offers nothing to move once the file is shared", () => {
    const row = mount(FileItem, { props: { item: { ...item, shareHref: null } } });

    expect(row.find("[data-file-share]").exists()).toBe(false);
});
