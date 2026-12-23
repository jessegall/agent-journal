// @vitest-environment happy-dom
import { Editor } from "@tiptap/core";
import { afterEach, expect, test } from "vitest";
import { TEXT_EXTENSIONS } from "./textExtensions";
import { insertFile, rememberPosition } from "./textFiles";

const editors: Editor[] = [];

// An editor that stays open looks at the page once more after the test, when there is none any more.
afterEach(() => editors.splice(0).forEach((editor) => editor.destroy()));

function opened(editor: Editor): Editor {
    editors.push(editor);

    return editor;
}

function editorWith(content: string): Editor {
    return opened(new Editor({ extensions: TEXT_EXTENSIONS, content }));
}

test("what is typed after a picture was added stands behind it", () => {
    const editor = editorWith("<p>Before</p>");

    insertFile(editor, { href: "/uploads/texts/a.png", name: "a.png", isImage: true }, 7);
    editor.commands.insertContent("After");

    expect(editor.getMarkdown()).toContain("![a.png](/uploads/texts/a.png)");
    expect(editor.getText()).toMatch(/Before\s+After/);
});

test("a file comes where the cursor stood, also when words were typed before it in the meantime", () => {
    const editor = editorWith("<p>Here: and on</p>");

    editor.commands.setTextSelection(6);

    const position = rememberPosition(editor);

    editor.commands.insertContentAt(1, "Look ");
    insertFile(editor, { href: "/uploads/texts/garden.csv", name: "garden.csv", isImage: false }, position.take());

    expect(editor.getText()).toContain("Look Here:garden.csv");
});
