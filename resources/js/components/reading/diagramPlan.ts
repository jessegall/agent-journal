import type { DiagramArrow, DiagramStep, FlowDiagram } from "@components/reading/flowDiagram";

/** Where the box of a step stands, in pixels. */
export type StepPlace = { step: DiagramStep; left: number; top: number; width: number; height: number };

/** The line of an arrow through its corners, the head at its end, and where the word on it stands. */
export type ArrowLine = {
    key: string;
    corners: Corner[];
    path: string;
    head: string | null;
    label: string;
    labelAt: { x: number; y: number; anchor: "start" | "middle" };
};

export type DiagramPlan = { places: StepPlace[]; lines: ArrowLine[]; width: number; height: number };

type Corner = { x: number; y: number };

/** How an arrow goes: straight on, or along the gaps between the boxes to one side of the step it ends at. */
type Way = "right" | "down" | "aside" | "turned" | "below" | "around" | "back" | "under";

type Route = { arrow: DiagramArrow; way: Way };

const BOX = { width: 135, height: 60, padding: 20 };
const GAP = { column: 60, row: 56 };
const LANE = { first: 20, step: 6 };
const HEAD = { length: 6, half: 3, space: 2 };
const PORT = 16;
const LINE_HEIGHT = 18;
const LETTERS_ON_LINE = 15;
const LETTER_WIDTH = 6.5;
const LABEL_SPACE = 24;

/**
 * Where every box, arrow and word of a diagram stands. An arrow that cannot go straight on follows the gaps between the
 * boxes, so it never runs through one, and arrows from different steps have a line of their own in a gap.
 */
export function planOf({ steps, arrows }: FlowDiagram): DiagramPlan {
    const taken = new Set(steps.map(({ column, row }) => `${column} ${row}`));
    const routes = arrows.map((arrow) => ({ arrow, way: wayOf(arrow, taken) }));
    const columnCount = Math.max(...steps.map(({ column }) => column)) + 1;
    const rowCount = Math.max(...steps.map(({ row }) => row)) + 1;
    const besides = Array.from({ length: columnCount }, () => new Map<string, number>());
    const belows = Array.from({ length: rowCount }, () => new Map<string, number>());

    for (const route of routes) {
        for (const column of columnGapsOf(route)) takeLane(besides[column], route.arrow.from);
        for (const row of rowGapsOf(route)) takeLane(belows[row], route.arrow.from);
    }

    const columnGaps = besides.map((lanes, column) => {
        const words = Math.max(0, ...routes.map((route) => (labelGapOf(route) === column ? labelWidthOf(route) : 0)));

        return Math.max(GAP.column, words + LABEL_SPACE) + Math.max(0, lanes.size - 1) * LANE.step;
    });

    const rowGaps = belows.map((lanes) => GAP.row + Math.max(0, lanes.size - 1) * LANE.step);
    const heights = belows.map((_, row) => heightOf(steps.filter((step) => step.row === row)));
    const lefts = startsOf(columnGaps.map((gap) => BOX.width + gap));
    const tops = startsOf(rowGaps.map((gap, row) => heights[row] + gap));
    const lastColumn = columnCount - 1;
    const lastRow = rowCount - 1;

    return {
        places: steps.map(placeOf),
        lines: routes.map(lineOf),
        width: lefts[lastColumn] + BOX.width + (besides[lastColumn].size > 0 ? columnGaps[lastColumn] : 0),
        height: tops[lastRow] + heights[lastRow] + (belows[lastRow].size > 0 ? rowGaps[lastRow] - GAP.row / 2 + 2 : 0),
    };

    function placeOf(step: DiagramStep): StepPlace {
        const [left, top] = [lefts[step.column], tops[step.row]];

        return { step, left, top, width: BOX.width, height: heights[step.row] };
    }

    /** Where the line of the step stands in the gap to the right of a column. */
    function besideOf(column: number, step: DiagramStep): number {
        return lefts[column] + BOX.width + LANE.first + (besides[column].get(step.key) ?? 0) * LANE.step;
    }

    /** Where the line of the step stands in the gap below a row. */
    function belowOf(row: number, step: DiagramStep): number {
        return tops[row] + heights[row] + GAP.row / 2 + (belows[row].get(step.key) ?? 0) * LANE.step;
    }

    function lineOf({ arrow, way }: Route): ArrowLine {
        const { from, to, label, hasHead } = arrow;
        const corners = cornersOf(from, to, way);

        return {
            key: JSON.stringify([from.key, to.key]),
            corners,
            path: corners.map(({ x, y }, at) => `${at === 0 ? "M" : "L"}${x} ${y}`).join(""),
            head: hasHead ? headAt(corners) : null,
            label,
            labelAt: labelAt(corners, way),
        };
    }

    function cornersOf(from: DiagramStep, to: DiagramStep, way: Way): Corner[] {
        const start = placeOf(from);
        const end = placeOf(to);
        const startMiddle = { x: start.left + start.width / 2, y: start.top + start.height / 2 };
        const endMiddle = { x: end.left + end.width / 2, y: end.top + end.height / 2 };
        const startRight = { x: start.left + start.width, y: startMiddle.y };
        const startBottom = { x: startMiddle.x, y: start.top + start.height };
        const endLeft = { x: end.left - HEAD.space, y: endMiddle.y };
        const endTop = { x: endMiddle.x, y: end.top - HEAD.space };
        const endRight = { x: end.left + end.width + HEAD.space, y: endMiddle.y + PORT };
        const endBottom = { x: endMiddle.x + PORT, y: end.top + end.height + HEAD.space };
        const beside = besideOf(from.column, from);
        const below = belowOf(from.row, from);

        switch (way) {
            case "right":
                return [startRight, endLeft];
            case "down":
                return [startBottom, endTop];
            case "aside":
                return [startRight, { x: beside, y: startRight.y }, { x: beside, y: endLeft.y }, endLeft];
            case "turned":
                return [startBottom, { x: startBottom.x, y: below }, { x: endTop.x, y: below }, endTop];
            case "below": {
                const y = belowOf(to.row - 1, from);

                return [startRight, { x: beside, y: startRight.y }, { x: beside, y }, { x: endTop.x, y }, endTop];
            }
            case "around":
                return [startRight, { x: beside, y: startRight.y }, { x: beside, y: endRight.y }, endRight];
            case "back": {
                const x = besideOf(to.column, from);

                return [startBottom, { x: startBottom.x, y: below }, { x, y: below }, { x, y: endRight.y }, endRight];
            }
            case "under":
                return [startBottom, { x: startBottom.x, y: below }, { x: endBottom.x, y: below }, endBottom];
        }
    }
}

/** Takes the next free line in a gap for the arrows of a step; they share one. */
function takeLane(lanes: Map<string, number>, step: DiagramStep): void {
    if (!lanes.has(step.key)) lanes.set(step.key, lanes.size);
}

function wayOf({ from, to }: DiagramArrow, taken: Set<string>): Way {
    const across = to.column - from.column;
    const down = to.row - from.row;

    if (down === 0 && across > 0 && isClear(from, across, 0, taken)) return "right";
    if (across === 0 && down > 0 && isClear(from, 0, down, taken)) return "down";
    if (down === 0) return "under";
    if (across === 0) return "around";
    if (across === 1) return "aside";
    if (down === 1) return "turned";
    if (across > 1 && down > 1) return "below";

    return "back";
}

/** Whether no other box stands between a step and the one so many places to the right or down. */
function isClear({ column, row }: DiagramStep, across: number, down: number, taken: Set<string>): boolean {
    const between = Array.from({ length: Math.max(across, down) - 1 }, (_, at) => at + 1);

    return !between.some((at) => taken.has(`${column + (across > 0 ? at : 0)} ${row + (down > 0 ? at : 0)}`));
}

/** The columns with a gap to their right that the arrow goes up or down in. */
function columnGapsOf({ arrow, way }: Route): number[] {
    if (way === "aside" || way === "below" || way === "around") return [arrow.from.column];

    return way === "back" ? [arrow.to.column] : [];
}

/** The rows with a gap below them that the arrow goes to a side in. */
function rowGapsOf({ arrow, way }: Route): number[] {
    if (way === "turned" || way === "back" || way === "under") return [arrow.from.row];

    return way === "below" ? [arrow.to.row - 1] : [];
}

/** The column with a gap to its right that holds the word on the arrow; none for a word that stands below a box. */
function labelGapOf({ arrow, way }: Route): number | null {
    if (way === "right" || way === "aside" || way === "around") return arrow.from.column;

    return way === "back" ? arrow.to.column : null;
}

function labelWidthOf({ arrow, way }: Route): number {
    if (arrow.label === "") return 0;

    return arrow.label.length * LETTER_WIDTH + (way === "right" ? 0 : LANE.first);
}

/** How high the boxes of a row are, for the one with the most words in it. */
function heightOf(steps: DiagramStep[]): number {
    const lines = Math.max(...steps.map(({ name }) => lineCountOf(name)));

    return Math.max(BOX.height, lines * LINE_HEIGHT + BOX.padding);
}

/** How many lines the words take in a box, broken between words and within one that is too long. */
function lineCountOf(name: string): number {
    let lines = 1;
    let used = 0;

    for (const word of name.split(" ")) {
        if (used > 0 && used + 1 + word.length > LETTERS_ON_LINE) {
            lines += 1;
            used = 0;
        }

        used += word.length + (used > 0 ? 1 : 0);
        lines += Math.max(0, Math.ceil(used / LETTERS_ON_LINE) - 1);
        used = used > LETTERS_ON_LINE ? used % LETTERS_ON_LINE : used;
    }

    return lines;
}

function startsOf(sizes: number[]): number[] {
    let start = 0;

    return sizes.map((size) => {
        const here = start;

        start += size;

        return here;
    });
}

function headAt(corners: Corner[]): string {
    const { x, y } = corners[corners.length - 1];
    const before = corners[corners.length - 2];
    const [across, down] = [Math.sign(x - before.x), Math.sign(y - before.y)];
    const tail = { x: x - across * HEAD.length, y: y - down * HEAD.length };
    const side = { x: down * HEAD.half, y: across * HEAD.half };

    return `M${tail.x + side.x} ${tail.y + side.y}L${x + across} ${y + down}L${tail.x - side.x} ${tail.y - side.y}z`;
}

function labelAt(corners: Corner[], way: Way): ArrowLine["labelAt"] {
    const end = corners[corners.length - 1];
    const before = corners[corners.length - 2];

    if (way === "right" || way === "aside") return { x: (before.x + end.x) / 2, y: end.y - 8, anchor: "middle" };
    if (way === "around" || way === "back") return { x: before.x + 6, y: end.y - 8, anchor: "start" };
    if (way === "under") return { x: end.x + 10, y: end.y + 16, anchor: "start" };
    if (way === "down") return { x: end.x + 10, y: corners[0].y + 32, anchor: "start" };

    return { x: end.x + 10, y: end.y - 10, anchor: "start" };
}
