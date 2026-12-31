import type { Component } from "vue";
import ChartCard from "@components/reading/ChartCard.vue";
import LiveChartCard from "@components/reading/LiveChartCard.vue";
import { chartHeadOf, chartSourceOf, isChart } from "@components/reading/chartText";
import FlowDiagram from "@components/reading/FlowDiagram.vue";
import { diagramIn } from "@components/reading/flowDiagram";

/** What is drawn in place of a code block. */
export type DrawnCode = { is: Component; props: Record<string, unknown> };

/**
 * The drawing of a code block: a chart or a diagram; none for any other code. One that is still being written has a
 * drawing only for a chart whose kind can be read.
 */
export function drawnCodeOf(language: string | null, code: string, isWriting = false): DrawnCode | null {
    if (isChart(language)) {
        if (!isWriting && chartSourceOf(code) !== null) return { is: LiveChartCard, props: { code } };

        return isWriting && chartHeadOf(code) === null ? null : { is: ChartCard, props: { code, isWriting } };
    }

    const diagram = isWriting ? null : diagramIn(language, code);

    return diagram === null ? null : { is: FlowDiagram, props: { diagram } };
}
