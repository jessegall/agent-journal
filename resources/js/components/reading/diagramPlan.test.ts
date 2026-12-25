import { describe, expect, it } from "vitest";
import { planOf, type ArrowLine, type DiagramPlan, type StepPlace } from "./diagramPlan";
import { DIAGRAM, diagramIn } from "./flowDiagram";

function planIn(text: string): DiagramPlan {
    const diagram = diagramIn(DIAGRAM, text);

    if (diagram === null) throw new Error("not read");

    return planOf(diagram);
}

/** The boxes a line runs through, its two ends left out. */
function crossedBy({ corners }: ArrowLine, places: StepPlace[]): string[] {
    const pieces = corners.slice(1).map((corner, at) => [corners[at], corner]);
    const crossed = places.filter(({ left, top, width, height }) =>
        pieces.some(
            ([a, b]) =>
                Math.max(a.x, b.x) > left &&
                Math.min(a.x, b.x) < left + width &&
                Math.max(a.y, b.y) > top &&
                Math.min(a.y, b.y) < top + height,
        ),
    );

    return crossed.map(({ step }) => step.name);
}

/** Arrows between so many steps, the same ones on every run. */
function mixedArrows(steps: number, arrows: number): string {
    const lines = Array.from(
        { length: arrows },
        (_, at) => `Step ${(at * 7) % steps} -word-> Step ${(at * 13 + 5) % steps}`,
    );

    return lines.join("\n");
}

describe("planOf", () => {
    it("draws straight on to the next step, and down to the one aside", () => {
        const { places, lines, width, height } = planIn("Free? -yes-> Book\nFree? -no-> Wait");

        expect(places.map(({ left, top }) => [left, top])).toEqual([
            [0, 0],
            [195, 0],
            [0, 116],
        ]);
        expect(lines.map(({ corners }) => corners.length)).toEqual([2, 2]);
        expect([width, height]).toEqual([330, 176]);
    });

    it("leads an arrow round the boxes that stand between its steps", () => {
        const { places, lines } = planIn("A -> B -> C -> D\nA -> D\nD -> A\nC -> C");

        expect(lines).toHaveLength(6);
        for (const line of lines) expect(crossedBy(line, places)).toEqual([]);
    });

    it("draws no arrow through a box, however many there are, and all of it within its size", () => {
        for (const text of [mixedArrows(12, 30), mixedArrows(60, 160), mixedArrows(300, 500)]) {
            const { places, lines, width, height } = planIn(text);
            const corners = lines.flatMap((line) => line.corners);

            for (const line of lines) expect(crossedBy(line, places)).toEqual([]);
            expect(Math.max(...corners.map(({ x }) => x))).toBeLessThanOrEqual(width);
            expect(Math.max(...corners.map(({ y }) => y))).toBeLessThanOrEqual(height);
        }
    });

    it("gives arrows from different steps a line of their own in the same gap", () => {
        const { lines } = planIn("A -> B\nC -> D\nA -> D\nC -> B");
        const [, , toLower, toUpper] = lines;

        expect(toLower.corners[1].x).not.toBe(toUpper.corners[1].x);
    });

    it("makes room for a long word on an arrow and for many words in a box", () => {
        const label = "when the part is not in stock yet";
        const { places } = planIn(`Ask -${label}-> ${"Order the part and wait for it ".repeat(4).trim()}`);

        expect(places[1].left - places[0].left - places[0].width).toBeGreaterThan(label.length * 6);
        expect(places[1].height).toBeGreaterThan(60);
    });
});
