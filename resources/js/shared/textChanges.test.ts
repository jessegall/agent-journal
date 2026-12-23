// @vitest-environment happy-dom
import { Editor } from "@tiptap/core";
import { afterEach, describe, expect, it } from "vitest";
import { MarkdownText } from "./markdownText";
import { findWords } from "./markedWords";
import type { QuotedWords } from "./quotedWords";
import { changesBetween } from "./textChanges";
import { TEXT_EXTENSIONS } from "./textExtensions";

const editors: Editor[] = [];

// An editor that stays open looks at the page once more after the test, when there is none any more.
afterEach(() => editors.splice(0).forEach((editor) => editor.destroy()));

function opened(editor: Editor): Editor {
    editors.push(editor);

    return editor;
}

function docOf(text: string) {
    const editor = opened(new Editor({ extensions: TEXT_EXTENSIONS }));

    new MarkdownText(editor).open(text);

    return editor;
}

describe("changesBetween", () => {
    it("marks only the words that came and those that went", () => {
        const after = docOf("Every night one copy.\n\nIt stays for two weeks.");
        const before = after.schema.nodeFromJSON(
            docOf("Every night one copy.\n\nIt stays for thirty days.").state.doc.toJSON(),
        );
        const marks = changesBetween(before, after.state.doc).find();
        const added = marks
            .filter((mark) => mark.to > mark.from)
            .map((mark) => after.state.doc.textBetween(mark.from, mark.to));

        expect(added.join(" ")).toBe("two weeks");
        expect(marks.length).toBeGreaterThan(added.length);
    });

    it("marks nothing in the same text", () => {
        const after = docOf("# Garden\n\n- one\n- two");
        const before = after.schema.nodeFromJSON(docOf("# Garden\n\n- one\n- two").state.doc.toJSON());

        expect(changesBetween(before, after.state.doc).find()).toEqual([]);
    });
});

function quoted(words: string): QuotedWords {
    return { words, before: "", after: "", start: null };
}

describe("findWords", () => {
    it("finds words over two blocks, and none that are gone", () => {
        const document = docOf("First line.\n\nSecond line.").state.doc;
        const range = findWords(document, quoted("line.\nSecond"));

        expect(range && document.textBetween(range.from, range.to, "\n")).toBe("line.\nSecond");
        expect(findWords(document, quoted("Third"))).toBeUndefined();
    });
});
