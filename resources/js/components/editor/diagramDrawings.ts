import { Extension } from "@tiptap/core";
import { Plugin, TextSelection, type EditorState } from "@tiptap/pm/state";
import { Decoration, DecorationSet, type EditorView } from "@tiptap/pm/view";
import { h, render } from "vue";
import ChartCard from "@components/reading/ChartCard.vue";
import LiveChartCard from "@components/reading/LiveChartCard.vue";
import { chartIn, chartSourceOf, isChart } from "@components/reading/chartText";
import FlowDiagram from "@components/reading/FlowDiagram.vue";
import { diagramIn, unfinishedDiagramIn } from "@components/reading/flowDiagram";
import type { DrawnCode } from "@components/reading/drawnCode";

/**
 * Draws each chart and diagram of a text in the editor. Its lines show under it while the cursor stands in them, which a
 * press on the drawing does. The editor leaves every press and key on a drawing to the drawing itself.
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
        const end = position + node.nodeSize;
        const isWrittenIn = selection.from > position && selection.to < end;
        const drawn = drawnIn(node.attrs.language, text, isWrittenIn);

        if (drawn === null) return false;

        decorations.push(
            Decoration.widget(position, (view, placeOf) => drawingOf(drawn, view, placeOf), {
                key: `drawing ${node.attrs.language} ${text}`,
                stopEvent: () => true,
                ignoreSelection: true,
                destroy: (element) => render(null, element as HTMLElement),
            }),
        );

        if (!isWrittenIn) decorations.push(Decoration.node(position, end, { class: "hidden" }));

        return false;
    });

    return DecorationSet.create(doc, decorations);
}

/** While the cursor stands in the lines, what is understood of them; a chart shows once it can be drawn. */
function drawnIn(language: string | null, text: string, isWrittenIn: boolean): DrawnCode | null {
    if (isChart(language)) {
        if (chartSourceOf(text) !== null) return isWrittenIn ? null : { is: LiveChartCard, props: { code: text } };

        return isWrittenIn && !chartIn(text).chart ? null : { is: ChartCard, props: { code: text } };
    }

    const diagram = (isWrittenIn ? unfinishedDiagramIn : diagramIn)(language, text);

    return diagram === null ? null : { is: FlowDiagram, props: { diagram } };
}

function drawingOf(drawn: DrawnCode, view: EditorView, placeOf: () => number | undefined): HTMLElement {
    const element = document.createElement("div");

    element.contentEditable = "false";
    element.className = "reading-code pt-8";
    render(h(drawn.is, drawn.props), element);
    element.addEventListener("click", ({ target }) => {
        const place = placeOf();

        if (place === undefined || (target as Element).closest("button, [data-chart-area]") !== null) return;

        view.dispatch(view.state.tr.setSelection(TextSelection.create(view.state.doc, place + 1)));
        view.focus();
    });

    return element;
}
