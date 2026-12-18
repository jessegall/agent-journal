import type { ScriptFlowData, ScriptFlowStepData } from "@generated/types/scripts";
import { translate } from "@shared/translate";

/** One box of the chart: a pill for the start and the end, a rectangle for a statement. */
export type FlowNode = {
    key: string;
    x: number;
    y: number;
    width: number;
    isPill: boolean;
    keyword: string;
    text: string | null;
    line: number;
};

/** One straight connector: as wide or as high as it is long, and one pixel the other way. */
export type FlowLine = { key: string; x: number; y: number; width: number; height: number };

/** The word beside a branch. */
export type FlowLabel = { key: string; x: number; y: number; text: string };

export type FlowLayout = { width: number; height: number; nodes: FlowNode[]; lines: FlowLine[]; labels: FlowLabel[] };

export const NODE_HEIGHT = 32;
const PILL_WIDTH = 150;
const STEP_WIDTH = 224;
const CONDITION_WIDTH = 240;
const NARROWEST_COLUMN = 124;
const EMPTY_COLUMN = 56;
const COLUMN_GAP = 16;
const STEP_GAP = 28;
const BRANCH_GAP = 24;

/** The width a run of steps needs so that no box gets narrower than one can read; little for a branch without steps. */
function neededWidth(steps: ScriptFlowStepData[]): number {
    if (steps.length === 0) return EMPTY_COLUMN;

    const widths = steps.map((step) =>
        step.keyword === "IF" ? neededWidth(step.yes) + neededWidth(step.no) + COLUMN_GAP : NARROWEST_COLUMN,
    );

    return Math.max(NARROWEST_COLUMN, ...widths);
}

/**
 * Where each box and connector of a handler stands: from its trigger down to its end, an IF with its yes and no side by
 * side and joined again below. It is as wide as it is given, or as its branches need.
 */
export function layoutFlow(flow: ScriptFlowData, availableWidth: number): FlowLayout {
    const width = Math.max(availableWidth, neededWidth(flow.steps));
    const layout: FlowLayout = { width, height: 0, nodes: [], lines: [], labels: [] };
    const centre = width / 2;

    function addNode(node: Omit<FlowNode, "key" | "x"> & { centre: number }): void {
        const { centre: middle, ...box } = node;
        layout.nodes.push({ ...box, key: `${box.keyword}-${box.line}-${middle}`, x: middle - box.width / 2 });
    }

    function addDown(x: number, from: number, to: number): void {
        if (to > from) layout.lines.push({ key: `down-${x}-${from}`, x, y: from, width: 1, height: to - from });
    }

    function addAcross(from: number, to: number, y: number): void {
        layout.lines.push({ key: `across-${from}-${y}`, x: from, y, width: to - from + 1, height: 1 });
    }

    /** Places the steps in their column, each under a connector, and gives where the last one ends. */
    function addSteps(steps: ScriptFlowStepData[], left: number, columnWidth: number, top: number): number {
        const middle = left + columnWidth / 2;

        return steps.reduce((from, step) => {
            const y = from + STEP_GAP;
            const isCondition = step.keyword === "IF";
            const boxWidth = Math.min(columnWidth, isCondition ? CONDITION_WIDTH : STEP_WIDTH);
            addDown(middle, from, y);
            addNode({
                centre: middle,
                y,
                width: boxWidth,
                isPill: false,
                keyword: step.keyword,
                text: step.text,
                line: step.line,
            });

            return isCondition ? addBranches(step, left, columnWidth, y + NODE_HEIGHT) : y + NODE_HEIGHT;
        }, top);
    }

    /** Places both branches of an IF and joins them under the longest. */
    function addBranches(step: ScriptFlowStepData, left: number, columnWidth: number, top: number): number {
        const middle = left + columnWidth / 2;
        const needed = { yes: neededWidth(step.yes), no: neededWidth(step.no) };
        const spare = columnWidth - COLUMN_GAP - needed.yes - needed.no;
        const yesWidth = needed.yes + (spare * needed.yes) / (needed.yes + needed.no);
        const noWidth = columnWidth - COLUMN_GAP - yesWidth;
        const noLeft = left + yesWidth + COLUMN_GAP;
        const yesMiddle = left + yesWidth / 2;
        const noMiddle = noLeft + noWidth / 2;
        const fork = top + BRANCH_GAP;

        addDown(middle, top, fork);
        addAcross(yesMiddle, noMiddle, fork);
        layout.labels.push({
            key: `yes-${step.line}`,
            x: yesMiddle + 7,
            y: fork + 5,
            text: translate("scripts.frontend.flow.yes"),
        });
        layout.labels.push({
            key: `no-${step.line}`,
            x: noMiddle + 7,
            y: fork + 5,
            text: translate("scripts.frontend.flow.no"),
        });

        const yesEnd = addSteps(step.yes, left, yesWidth, fork);
        const noEnd = addSteps(step.no, noLeft, noWidth, fork);
        const join = Math.max(yesEnd, noEnd) + BRANCH_GAP;

        addDown(yesMiddle, yesEnd, join);
        addDown(noMiddle, noEnd, join);
        addAcross(yesMiddle, noMiddle, join);

        return join;
    }

    addNode({ centre, y: 0, width: PILL_WIDTH + 40, isPill: true, keyword: "ON", text: flow.trigger, line: flow.line });
    const bottom = addSteps(flow.steps, 0, width, NODE_HEIGHT);
    const end = bottom + BRANCH_GAP;
    addDown(centre, bottom, end);
    addNode({ centre, y: end, width: PILL_WIDTH, isPill: true, keyword: "END", text: null, line: flow.endLine });
    layout.height = end + NODE_HEIGHT;

    return layout;
}
