// @vitest-environment happy-dom
import { Editor } from "@tiptap/core";
import { describe, expect, it, vi } from "vitest";
import { CodeColors } from "./codeColorsExtension";
import { TEXT_EXTENSIONS } from "./textExtensions";

describe("CodeColors", () => {
    it("colours a code block of the editor by its language and leaves its text as it is", async () => {
        const element = document.createElement("div");
        const editor = new Editor({
            element,
            extensions: [...TEXT_EXTENSIONS, CodeColors],
            content: "Run:\n\n```sql\nSELECT 1\n```",
            contentType: "markdown",
            editable: false,
        });

        await vi.waitFor(() => expect(element.querySelector("pre .tok-keyword")).not.toBeNull());

        expect(element.querySelector("pre")!.textContent).toBe("SELECT 1");
        expect(editor.getMarkdown()).toContain("SELECT 1");

        editor.destroy();
    });

    it("colours code that comes after the editor started", async () => {
        const element = document.createElement("div");
        const editor = new Editor({ element, extensions: [...TEXT_EXTENSIONS, CodeColors], editable: false });

        editor.commands.setContent("```sql\nSELECT 1\n```", { contentType: "markdown" });

        await vi.waitFor(() => expect(element.querySelector("pre .tok-keyword")).not.toBeNull());

        editor.destroy();
    });
});
