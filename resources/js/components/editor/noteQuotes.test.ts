// @vitest-environment happy-dom
import { Editor } from "@tiptap/core";
import { expect, it } from "vitest";
import { MarkdownText } from "@shared/markdownText";
import { TEXT_EXTENSIONS } from "@shared/textExtensions";
import { NoteQuotes } from "./noteQuotes";

it("shows a note without the words that make it one, and keeps them in the text", () => {
    const editor = new Editor({ extensions: [...TEXT_EXTENSIONS, NoteQuotes] });
    const text = "> [!NOTE]\n> Bring the part.\n\n> Only a quote.";
    const markdown = new MarkdownText(editor);

    markdown.open(text);

    expect(editor.view.dom.querySelectorAll("blockquote")).toHaveLength(2);
    expect(editor.view.dom.querySelectorAll(".note-quote")).toHaveLength(1);
    expect(editor.view.dom.querySelector(".note-quote .hidden")?.textContent).toBe("[!NOTE] ");
    expect(markdown.write()).toBe(text);

    editor.commands.insertContentAt(24, "!");

    expect(markdown.write()).toMatch(/^> \[!NOTE\]\n> Bring/);
    expect(markdown.write()).toContain("!");
    editor.destroy();
});
