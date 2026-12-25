import { Extension } from "@tiptap/core";
import { Plugin, TextSelection, type EditorState } from "@tiptap/pm/state";
import { Decoration, DecorationSet, type EditorView } from "@tiptap/pm/view";
import { h, render } from "vue";
import FlowDiagram from "@components/reading/FlowDiagram.vue";
import { DIAGRAM, flowDiagramOf } from "@components/reading/flowDiagram";

/**
 * Draws each diagram of a text in the editor. Its lines show under it while the cursor stands in them, which a press on
 * the diagram does.
 */
export const DiagramDrawings = Extension.create({
    name: "diagramDrawings",

    addProseMirrorPlugins: () => [new Plugin({ props: { decorations: drawingsOf } })],
});

function drawingsOf({ doc, selection }: EditorState): DecorationSet {
    const decorations: Decoration[] = [];

    doc.descendants((node, position) => {
        if (node.type.name !== "codeBlock") return true;

        const text = node.textContent;

        if (node.attrs.language !== DIAGRAM || flowDiagramOf(text).steps.length === 0) return false;

        const end = position + node.nodeSize;
        const isWrittenIn = selection.from > position && selection.to < end;

        decorations.push(
            Decoration.widget(position, (view, placeOf) => drawingOf(text, view, placeOf), {
                key: `diagram ${text}`,
                destroy: (element) => render(null, element as HTMLElement),
            }),
        );

        if (!isWrittenIn) decorations.push(Decoration.node(position, end, { class: "hidden" }));

        return false;
    });

    return DecorationSet.create(doc, decorations);
}

function drawingOf(text: string, view: EditorView, placeOf: () => number | undefined): HTMLElement {
    const element = document.createElement("div");

    element.contentEditable = "false";
    element.className = "reading-code pt-3";
    render(h(FlowDiagram, { text }), element);
    element.addEventListener("click", ({ target }) => {
        const place = placeOf();

        if (place === undefined || (target as Element).closest("button") !== null) return;

        view.dispatch(view.state.tr.setSelection(TextSelection.create(view.state.doc, place + 1)));
        view.focus();
    });

    return element;
}
