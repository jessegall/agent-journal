// @vitest-environment happy-dom
import { Editor } from "@tiptap/core";
import { afterEach, expect, it } from "vitest";
import { MarkdownText } from "./markdownText";
import { TEXT_EXTENSIONS } from "./textExtensions";

const editors: Editor[] = [];

function opened(text: string): { editor: Editor; markdown: MarkdownText } {
    const editor = new Editor({ extensions: TEXT_EXTENSIONS });
    const markdown = new MarkdownText(editor);

    editors.push(editor);
    markdown.open(text);

    return { editor, markdown };
}

function typedAtEnd(text: string): string {
    const { editor, markdown } = opened(text);

    editor.commands.insertContentAt(editor.state.doc.child(0).nodeSize - 1, "!");

    return markdown.write();
}

afterEach(() => editors.splice(0).forEach((editor) => editor.destroy()));

it.each([
    ["the signs of a name", "Set a_b_c and {{ agent.name }} to 2 < 3 & 4 > 1"],
    ["HTML", "Before\n\n<details><summary>More</summary>\n\nHidden\n\n</details>\n\nAfter <br> it"],
    ["its own list signs and spaces", "* one\n* two\n\n\n1) first\n2) second\n"],
    ["a table as it was lined up", "| a | b |\n|---|:-:|\n| 1 | `x\\|y` |"],
    ["a link that is named at the end", "See [the page][1].\n\n[1]: https://example.com/a_b"],
    ["code", "```php\n$a_b = '<x>';\n```\n"],
    ["nothing", ""],
])("gives a text back as it was stored, with %s", (_, text) => {
    expect(opened(text).markdown.write()).toBe(text);
});

it("writes only the changed block anew, and leaves every other as it was", () => {
    expect(typedAtEnd("# Title\n* one\n* two\n\n<b>kept</b>  \nline\n")).toBe(
        "# Title!\n\n* one\n* two\n\n<b>kept</b>  \nline\n",
    );
});

it("shows a paragraph written over several lines as one, and gives its lines back", () => {
    const text = "Toolkits are shared\nby everyone.\n\n1. Is it there?\n   Then use it.\n\n```\none\ntwo\n```";
    const { editor, markdown } = opened(text);

    expect(editor.getText({ blockSeparator: "|" })).toContain("Toolkits are shared by everyone.|");
    expect(editor.getText({ blockSeparator: "|" })).toContain("Is it there? Then use it.|one\ntwo");
    expect(markdown.write()).toBe(text);
});

it.each([
    ["a_b_c and 2 < 3 & 4", "a_b_c and 2 < 3 & 4!"],
    ["<details>x</details>", "<details>x</details>!"],
    ["a \\*starred\\* word", "a \\*starred* word!"],
    ["see `a_b` and **this** too", "see `a_b` and **this** too!"],
])("puts no sign in a changed block that it does not need: %s", (text, written) => {
    expect(typedAtEnd(text)).toBe(written);
});
