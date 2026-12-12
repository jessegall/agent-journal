// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ChatFileEditList from "./ChatFileEditList.vue";
import type { ChatFileEditData } from "@generated/types/chat";

const rows = Array.from({ length: 8 }, (_, index) => ({
    type: index % 2 === 0 ? "add" : "del",
    text: `line ${index}`,
}));
const edit: ChatFileEditData = {
    key: "c1",
    change: { id: "c1", path: "/app/notes.md", movedFrom: null, type: "update", added: 4, removed: 4, entries: rows },
};
const empty = { emptyText: "No files changed yet", emptyLine: "Files show here", emptyIcon: "file" as const };

describe("ChatFileEditList", () => {
    it("shows each file with its counts and first lines, and opens to all of them", async () => {
        const view = mount(ChatFileEditList, { props: { edits: [edit], ...empty } });

        expect(view.get("[data-chat-file-edit-added]").text()).toBe("+4");
        expect(view.get("[data-chat-file-edit-removed]").text()).toBe("-4");
        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(5);

        await view.get("[data-chat-file-edit-toggle]").trigger("click");

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);
    });

    it("shows its empty state when no file was changed", () => {
        const view = mount(ChatFileEditList, { props: { edits: [], ...empty } });

        expect(view.text()).toContain(empty.emptyText);
    });
});
