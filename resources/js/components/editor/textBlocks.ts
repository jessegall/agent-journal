import type { ChainedCommands, Editor } from "@tiptap/core";
import { DIAGRAM } from "@components/reading/flowDiagram";
import { translate } from "@shared/translate";

/** A block a text can hold: what you can type in its place, and how it is put in. */
export interface TextBlock {
    key: string;
    label: string;
    typed: string;
    insert: (chain: ChainedCommands) => ChainedCommands;
    isActive?: (editor: Editor) => boolean;
}

const NEW_TABLE = { rows: 3, cols: 3, withHeaderRow: true };

/** A diagram, for a text whose page draws it. */
export const DIAGRAM_BLOCK: TextBlock = {
    key: "diagram",
    label: translate("core.frontend.editor.blocks.diagram"),
    typed: "",
    insert: (chain) =>
        chain.insertContent({
            type: "codeBlock",
            attrs: { language: DIAGRAM },
            content: [{ type: "text", text: translate("core.frontend.editor.blocks.new_diagram") }],
        }),
};

export const PLAIN_TEXT: TextBlock = {
    key: "text",
    label: translate("core.frontend.editor.blocks.text"),
    typed: "",
    insert: (chain) => chain.clearNodes(),
};

export const TEXT_BLOCKS: TextBlock[] = [
    {
        key: "heading",
        label: translate("core.frontend.editor.blocks.heading"),
        typed: "##",
        insert: (chain) => chain.setHeading({ level: 2 }),
        isActive: (editor) => editor.isActive("heading", { level: 2 }),
    },
    {
        key: "small_heading",
        label: translate("core.frontend.editor.blocks.small_heading"),
        typed: "###",
        insert: (chain) => chain.setHeading({ level: 3 }),
        isActive: (editor) => editor.isActive("heading", { level: 3 }),
    },
    {
        key: "bulleted_list",
        label: translate("core.frontend.editor.blocks.bulleted_list"),
        typed: "-",
        insert: (chain) => chain.toggleBulletList(),
        isActive: (editor) => editor.isActive("bulletList"),
    },
    {
        key: "numbered_list",
        label: translate("core.frontend.editor.blocks.numbered_list"),
        typed: "1.",
        insert: (chain) => chain.toggleOrderedList(),
        isActive: (editor) => editor.isActive("orderedList"),
    },
    {
        key: "checklist",
        label: translate("core.frontend.editor.blocks.checklist"),
        typed: "[ ]",
        insert: (chain) => chain.toggleTaskList(),
        isActive: (editor) => editor.isActive("taskList"),
    },
    {
        key: "quote",
        label: translate("core.frontend.editor.blocks.quote"),
        typed: ">",
        insert: (chain) => chain.setBlockquote(),
        isActive: (editor) => editor.isActive("blockquote"),
    },
    {
        key: "code",
        label: translate("core.frontend.editor.blocks.code"),
        typed: "```",
        insert: (chain) => chain.setCodeBlock(),
        isActive: (editor) => editor.isActive("codeBlock"),
    },
    {
        key: "divider",
        label: translate("core.frontend.editor.blocks.divider"),
        typed: "---",
        insert: (chain) => chain.setHorizontalRule(),
    },
    {
        key: "table",
        label: translate("core.frontend.editor.blocks.table"),
        typed: "",
        insert: (chain) => chain.insertTable(NEW_TABLE),
    },
    {
        key: "file",
        label: translate("core.frontend.editor.blocks.file"),
        typed: "",
        insert: (chain) => chain.chooseFile(),
    },
    {
        key: "record",
        label: translate("core.frontend.editor.blocks.record"),
        typed: "@",
        insert: (chain) => chain.insertContent("@"),
    },
];

/** The block the chosen words stand in. */
export function blockOf(editor: Editor): TextBlock {
    return TEXT_BLOCKS.find((block) => block.isActive?.(editor)) ?? PLAIN_TEXT;
}
