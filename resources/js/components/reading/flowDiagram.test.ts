import { describe, expect, it } from "vitest";
import { flowDiagramOf } from "./flowDiagram";

const TEXT = `Repair and day -> Enough minutes left?
Enough minutes left? -yes-> Parts in stock?
Enough minutes left? -no-> Try the next day
Parts in stock? -yes-> Slot is free`;

describe("flowDiagramOf", () => {
    it("puts the first arrow of a step to the right and the others down", () => {
        const places = flowDiagramOf(TEXT).steps.map(({ name, column, row }) => [name, column, row]);

        expect(places).toEqual([
            ["Repair and day", 0, 0],
            ["Enough minutes left?", 1, 0],
            ["Parts in stock?", 2, 0],
            ["Try the next day", 1, 1],
            ["Slot is free", 3, 0],
        ]);
    });

    it("keeps the word on an arrow, and gives an arrow without one none", () => {
        expect(flowDiagramOf(TEXT).arrows.map(({ label }) => label)).toEqual(["", "yes", "no", "yes"]);
    });

    it("draws an arrow back to a step that stands there already", () => {
        const { steps, arrows } = flowDiagramOf("Ask -> Check\nCheck -> Ask");

        expect(steps).toHaveLength(2);
        expect(arrows[1].to).toBe(arrows[0].from);
    });

    it("leaves out a line that is no arrow", () => {
        expect(flowDiagramOf("Only words")).toEqual({ steps: [], arrows: [] });
    });
});
