// @vitest-environment happy-dom
import { Editor } from "@tiptap/core";
import { afterEach, expect, it } from "vitest";
import { MarkdownText } from "./markdownText";
import { RecordNames } from "./recordNames";
import { TEXT_EXTENSIONS } from "./textExtensions";

const TASK = "task:01mank0dntajjvt2tyj2z95kr2";
const GONE = "task:01mank0dntajjvt2tyj2z95kr3";
const names = { [TASK]: { label: "task 1254", href: "/tasks/01mank0dntajjvt2tyj2z95kr2" } };

let editor: Editor;

afterEach(() => editor.destroy());

it("shows a named record as a link with its number, and gives the text back as it was", () => {
    const text = `See ${TASK}, \`${TASK}\` and ${GONE}.\n\n\`read ${TASK}\`\n\n\`\`\`\n${TASK}\n\`\`\``;

    editor = new Editor({ extensions: [...TEXT_EXTENSIONS, RecordNames.configure({ names: () => names })] });

    const markdown = new MarkdownText(editor);

    markdown.open(text);

    const links = [...editor.view.dom.querySelectorAll("a")];

    expect(links.map((link) => link.textContent)).toEqual(["task 1254", "task 1254"]);
    expect(links[0].getAttribute("href")).toBe(names[TASK].href);
    expect(markdown.write()).toBe(text);
});
