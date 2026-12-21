// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import MessageFiles from "./MessageFiles.vue";

it("shows pending pictures and files without download links or menus", () => {
    const createObjectURL = URL.createObjectURL;
    URL.createObjectURL = vi.fn(() => "blob:pending-picture");

    try {
        const files = [new File(["image"], "picture.png", { type: "image/png" }), new File(["text"], "notes.txt")];
        const view = mount(MessageFiles, { props: { files } });

        expect(view.get("[data-chat-sent-files] img").attributes("src")).toBe("blob:pending-picture");
        expect(view.text()).toContain("notes.txt");
        expect(view.find("a").exists()).toBe(false);
        expect(view.find("[data-item-menu]").exists()).toBe(false);
    } finally {
        URL.createObjectURL = createObjectURL;
    }
});
