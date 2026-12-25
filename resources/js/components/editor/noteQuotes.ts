import { Extension } from "@tiptap/core";
import { Plugin, type EditorState } from "@tiptap/pm/state";
import { Decoration, DecorationSet } from "@tiptap/pm/view";
import { h, render } from "vue";
import Icon from "@components/icon/Icon.vue";

/** What a quote opens with to be a note, one of the five marks GitHub knows, with the room after it. */
const NOTE = /^\[!(?:NOTE|TIP|IMPORTANT|WARNING|CAUTION)\]\s*/;

/**
 * Shows each quote of a text in the editor that opens with a mark such as [!NOTE] as the note it is on the page, without the
 * mark. It stays in the text.
 */
export const NoteQuotes = Extension.create({
    name: "noteQuotes",

    addProseMirrorPlugins: () => [new Plugin({ props: { decorations: notesOf } })],
});

function notesOf({ doc }: EditorState): DecorationSet {
    const decorations: Decoration[] = [];

    doc.descendants((node, position) => {
        if (node.type.name !== "blockquote") return !node.isTextblock;

        const [mark] = NOTE.exec(node.textContent) ?? [];

        if (mark === undefined) return false;

        const start = position + 2;

        decorations.push(
            Decoration.node(position, position + node.nodeSize, { class: "note-quote" }),
            Decoration.inline(start, start + mark.length, { class: "hidden" }),
            Decoration.widget(position + 1, iconOfNote, {
                key: "note",
                destroy: (element) => render(null, element as HTMLElement),
            }),
        );

        return false;
    });

    return DecorationSet.create(doc, decorations);
}

function iconOfNote(): HTMLElement {
    const element = document.createElement("span");

    element.contentEditable = "false";
    element.className = "absolute top-5.25 left-4.5 text-text-3";
    render(h(Icon, { name: "info", size: 15 }), element);

    return element;
}
