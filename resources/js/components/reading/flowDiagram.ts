/** The language a fenced code names to be drawn as a diagram. */
export const DIAGRAM = "diagram";

/** A step of a diagram with its place: how many steps it stands from the left, and how many from the top. */
export type DiagramStep = { name: string; column: number; row: number; isQuestion: boolean; isEnd: boolean };

/** An arrow from one step to another, with the word on it. */
export type DiagramArrow = { from: DiagramStep; to: DiagramStep; label: string };

export type FlowDiagram = { steps: DiagramStep[]; arrows: DiagramArrow[] };

const ARROW = /^(.+?)\s+-(?:\s*([^>-][^>]*?)\s*-)?>\s+(.+)$/;

/**
 * The steps and arrows of a diagram, one arrow to a line, such as `Enough minutes? -yes-> Parts in stock?`. The first arrow
 * of a step goes to the right and the others go down, each to the next free place.
 */
export function flowDiagramOf(text: string): FlowDiagram {
    const steps = new Map<string, DiagramStep>();
    const lines = text.split("\n").flatMap((line) => {
        const [, from, label = "", to] = ARROW.exec(line.trim()) ?? [];

        return from === undefined || to === undefined ? [] : [{ from, label, to }];
    });

    const leaving = new Map<string, number>();
    const arrows = lines.map(({ from, label, to }) => {
        const start = steps.get(from) ?? place(from, 0, steps.size === 0 ? 0 : lowestRow() + 1);
        const count = leaving.get(from) ?? 0;

        leaving.set(from, count + 1);

        const end =
            steps.get(to) ??
            (count === 0 ? place(to, start.column + 1, start.row) : place(to, start.column, start.row + 1));

        return { from: start, to: end, label };
    });

    for (const step of steps.values()) step.isEnd = !leaving.has(step.name) && step.row > 0;

    return { steps: [...steps.values()], arrows };

    function place(name: string, column: number, wantedRow: number): DiagramStep {
        let row = wantedRow;

        while ([...steps.values()].some((step) => step.column === column && step.row === row)) row += 1;

        const step = { name, column, row, isQuestion: name.endsWith("?"), isEnd: false };

        steps.set(name, step);

        return step;
    }

    function lowestRow(): number {
        return Math.max(...[...steps.values()].map(({ row }) => row));
    }
}
