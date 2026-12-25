import { describe, expect, it } from "vitest";
import { DIAGRAM, diagramIn, unfinishedDiagramIn, type FlowDiagram } from "./flowDiagram";

const TEXT = `Repair and day -> Enough minutes left?
Enough minutes left? -yes-> Parts in stock?
Enough minutes left? -no-> Try the next day
Parts in stock? -yes-> Slot is free`;

function read(text: string): FlowDiagram {
    const diagram = diagramIn(DIAGRAM, text);

    if (diagram === null) throw new Error("not read");

    return diagram;
}

function placesOf({ steps }: FlowDiagram): unknown[] {
    return steps.map(({ name, column, row }) => [name, column, row]);
}

describe("a diagram of lines with arrows", () => {
    it("puts the first arrow of a step to the right and a second one down", () => {
        expect(placesOf(read(TEXT))).toEqual([
            ["Repair and day", 0, 0],
            ["Enough minutes left?", 1, 0],
            ["Parts in stock?", 2, 0],
            ["Try the next day", 1, 1],
            ["Slot is free", 3, 0],
        ]);
    });

    it("puts the steps after one with more than two arrows beside each other", () => {
        expect(placesOf(read("Order -> Pay\nOrder -> Pack\nOrder -> Send"))).toEqual([
            ["Order", 0, 0],
            ["Pay", 1, 0],
            ["Pack", 1, 1],
            ["Send", 1, 2],
        ]);
    });

    it("keeps the word on an arrow, and gives an arrow without one none", () => {
        expect(read(TEXT).arrows.map(({ label }) => label)).toEqual(["", "yes", "no", "yes"]);
    });

    it("joins the arrows between the same two steps, with the words of both", () => {
        expect(read("Ask -yes-> Go\nAsk -maybe-> Go").arrows.map(({ label }) => label)).toEqual(["yes / maybe"]);
    });

    it("reads more arrows on one line", () => {
        expect(read("Call -> Book -done--> Repair").arrows.map(({ from, to }) => [from.name, to.name])).toEqual([
            ["Call", "Book"],
            ["Book", "Repair"],
        ]);
    });

    it("draws an arrow back to a step that stands there already", () => {
        const { steps, arrows } = read("Ask -> Check\nCheck -> Ask");

        expect(steps).toHaveLength(2);
        expect(arrows[1].to).toBe(arrows[0].from);
    });

    it("reads no code in another language", () => {
        expect(diagramIn("php", TEXT)).toBeNull();
        expect(diagramIn(null, TEXT)).toBeNull();
    });

    it("reads none with a line that is no arrow, which only one that is still written may have", () => {
        const text = "Call -> Book\nBook ->";

        expect(diagramIn(DIAGRAM, text)).toBeNull();
        expect(unfinishedDiagramIn(DIAGRAM, text)?.steps).toHaveLength(2);
        expect(unfinishedDiagramIn(DIAGRAM, "Only words")).toBeNull();
    });

    it("reads none with more arrows than a page can show", () => {
        const linesOf = (count: number) => Array.from({ length: count }, (_, at) => `Step ${at} -> Step ${at + 1}`);

        expect(read(linesOf(500).join("\n")).steps).toHaveLength(501);
        expect(diagramIn(DIAGRAM, linesOf(501).join("\n"))).toBeNull();
    });
});
