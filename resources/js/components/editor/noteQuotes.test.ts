// @vitest-environment happy-dom
import { Editor } from "@tiptap/core";
import { expect, it } from "vitest";
import { MarkdownText } from "@shared/markdownText";
import { TEXT_EXTENSIONS } from "@shared/textExtensions";
import { NoteQuotes } from "./noteQuotes";

it.each(["NOTE", "WARNING"])(
    "shows a quote marked %s as a note without its mark, and keeps that in the text",
    (mark) => {
        const editor = new Editor({ extensions: [...TEXT_EXTENSIONS, NoteQuotes] });
        const text = `> [!${mark}]\n> Bring the part.\n\n> Only a quote.`;
        const markdown = new MarkdownText(editor);

        markdown.open(text);

        expect(editor.view.dom.querySelectorAll("blockquote")).toHaveLength(2);
        expect(editor.view.dom.querySelectorAll(".note-quote")).toHaveLength(1);
        expect(editor.view.dom.querySelector(".note-quote .hidden")?.textContent).toBe(`[!${mark}] `);
        expect(markdown.write()).toBe(text);

        editor.commands.insertContentAt(24, "!");

        expect(markdown.write().startsWith(`> [!${mark}]\n> Bring`)).toBe(true);
        expect(markdown.write()).toContain("!");
        editor.destroy();
    },
);
