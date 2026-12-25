import { arrowLinesOf } from "@components/reading/arrowLines";
import { isMermaidFlow, mermaidFlowOf } from "@components/reading/mermaidFlow";

/** The language a fenced code names to be drawn as a diagram. */
export const DIAGRAM = "diagram";

const MERMAID = "mermaid";
const MOST_ARROWS = 500;
const LONGEST_LINE = 1000;

/** One arrow as it is written: the keys of the steps at its ends, and the word on it. */
export type WrittenArrow = { from: string; to: string; label: string; hasHead: boolean };

/** What the lines of a diagram say. It is whole when every line of it is understood. */
export type WrittenFlow = {
    names: Map<string, { name: string; isQuestion: boolean }>;
    arrows: WrittenArrow[];
    goesDown: boolean;
    isWhole: boolean;
};

/** A step of a diagram with its place: how many steps it stands from the left, and how many from the top. */
export type DiagramStep = {
    key: string;
    name: string;
    column: number;
    row: number;
    isQuestion: boolean;
    isEnd: boolean;
};

/** An arrow from one step to another, with the word on it. One without a head is only a line. */
export type DiagramArrow = { from: DiagramStep; to: DiagramStep; label: string; hasHead: boolean };

export type FlowDiagram = { steps: DiagramStep[]; arrows: DiagramArrow[] };

/**
 * The diagram a fenced code draws; none for a code in another language, for one with a line that is not understood and for
 * one with more arrows than a page can show. A flowchart of Mermaid is read too.
 */
export function diagramIn(language: string | null, text: string): FlowDiagram | null {
    const written = writtenIn(language, text);

    return written?.isWhole ? diagramOf(written) : null;
}

/** The diagram of a code that is still being written: the lines that are not understood yet are left out. */
export function unfinishedDiagramIn(language: string | null, text: string): FlowDiagram | null {
    const written = writtenIn(language, text);

    return written === null ? null : diagramOf(written);
}

function writtenIn(language: string | null, text: string): WrittenFlow | null {
    const [name] = (language ?? "").toLowerCase().split(" ");
    const isMermaid = isMermaidFlow(text);

    if ((name !== DIAGRAM && name !== MERMAID) || (name === MERMAID && !isMermaid)) return null;

    const lines = text.split("\n").map((line) => line.trim());

    if (lines.some(({ length }) => length > LONGEST_LINE)) return null;

    const written = isMermaid ? mermaidFlowOf(lines) : arrowLinesOf(lines);

    return written.arrows.length === 0 || written.arrows.length > MOST_ARROWS ? null : written;
}

/**
 * Gives every step its place. The first arrow of a step goes on in the direction of the diagram and a second one turns
 * aside; the steps after one with more arrows stand beside each other. Each takes the next free place.
 */
function diagramOf({ names, arrows, goesDown }: WrittenFlow): FlowDiagram {
    const steps = new Map<string, DiagramStep>();
    const taken = new Set<string>();
    const joined = joinedArrows(arrows);
    const counts = new Map<string, number>();
    const leaving = new Map<string, number>();
    let lowest = -1;

    for (const { from } of joined) counts.set(from, (counts.get(from) ?? 0) + 1);

    const placed = joined.map(({ from, to, label, hasHead }) => {
        const start = steps.get(from) ?? place(from, 0, lowest + 1);
        const count = leaving.get(from) ?? 0;
        const isAside = count === 1 && counts.get(from) === 2;
        const { along, across } = wayOf(start);

        leaving.set(from, count + 1);

        const end = steps.get(to) ?? (isAside ? place(to, along, across + 1) : place(to, along + 1, across));

        return { from: start, to: end, label, hasHead };
    });

    for (const key of names.keys()) if (!steps.has(key)) place(key, 0, lowest + 1);
    for (const step of steps.values()) step.isEnd = !leaving.has(step.key) && wayOf(step).across > 0;

    return { steps: [...steps.values()], arrows: placed };

    function place(key: string, along: number, wanted: number): DiagramStep {
        let across = wanted;

        while (taken.has(`${along} ${across}`)) across += 1;

        const [column, row] = goesDown ? [across, along] : [along, across];
        const { name, isQuestion } = names.get(key) ?? { name: key, isQuestion: false };
        const step = { key, name, column, row, isQuestion, isEnd: false };

        taken.add(`${along} ${across}`);
        lowest = Math.max(lowest, across);
        steps.set(key, step);

        return step;
    }

    function wayOf({ column, row }: DiagramStep): { along: number; across: number } {
        return goesDown ? { along: row, across: column } : { along: column, across: row };
    }
}

/** The arrows with those between the same two steps made one, which has all their words. */
function joinedArrows(arrows: WrittenArrow[]): WrittenArrow[] {
    const joined = new Map<string, WrittenArrow>();

    for (const arrow of arrows) {
        const key = JSON.stringify([arrow.from, arrow.to]);
        const earlier = joined.get(key);
        const labels = [earlier?.label ?? "", arrow.label].filter((label) => label !== "");

        joined.set(key, { ...arrow, label: labels.join(" / "), hasHead: arrow.hasHead || !!earlier?.hasHead });
    }

    return [...joined.values()];
}
