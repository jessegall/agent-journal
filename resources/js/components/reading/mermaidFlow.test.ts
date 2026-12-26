import { describe, expect, it } from "vitest";
import { DIAGRAM, diagramIn } from "./flowDiagram";

function arrowsOf(text: string, language = "mermaid"): unknown[] | undefined {
    return diagramIn(language, text)?.arrows.map(({ from, to, label }) => [from.name, label, to.name]);
}

describe("a flowchart of Mermaid", () => {
    it("has the words of its steps and the words on its arrows", () => {
        const text = `%% How a call goes
flowchart LR
    call([Customer calls]) --> free{Slot free?}
    free -- yes --> book["Book it<br/>(at once)"]
    free -->|no| wait[(Waiting list)]
    wait -. later .-> free;
    classDef quiet fill:#333
    class wait quiet`;

        expect(arrowsOf(text)).toEqual([
            ["Customer calls", "", "Slot free?"],
            ["Slot free?", "yes", "Book it (at once)"],
            ["Slot free?", "no", "Waiting list"],
            ["Waiting list", "later", "Slot free?"],
        ]);
    });

    it("reads a chain, more steps at once and a line without spaces", () => {
        expect(arrowsOf("graph TD; A-->B & C==>D:::quiet")).toEqual([
            ["A", "", "B"],
            ["A", "", "C"],
            ["B", "", "D"],
            ["C", "", "D"],
        ]);
    });

    it("goes down, or to the right when it says so", () => {
        const placesIn = (header: string) =>
            diagramIn("mermaid", `${header}\nA --> B\nB --> C\nB --> D`)?.steps.map(({ column, row }) => [column, row]);

        expect(placesIn("flowchart TD")).toEqual([
            [0, 0],
            [0, 1],
            [0, 2],
            [1, 1],
        ]);
        expect(placesIn("flowchart LR")).toEqual([
            [0, 0],
            [1, 0],
            [2, 0],
            [1, 1],
        ]);
    });

    it("knows a question by its braces, and a line without a head", () => {
        const diagram = diagramIn("mermaid", "graph LR\nA{Free} --- B[Book]");

        expect(diagram?.steps.map(({ isQuestion }) => isQuestion)).toEqual([true, false]);
        expect(diagram?.arrows[0].hasHead).toBe(false);
    });

    it("is read in a diagram too", () => {
        expect(arrowsOf("flowchart LR\nA --> B", DIAGRAM)).toEqual([["A", "", "B"]]);
    });

    it("keeps a script in it as words", () => {
        expect(arrowsOf('graph LR\nA["<script>alert(1)</script>"] --> B')).toEqual([
            ["<script>alert(1)</script>", "", "B"],
        ]);
    });

    it.each([
        ["another kind", "sequenceDiagram\nAda->>Bob: Hello"],
        ["a group", "flowchart LR\nsubgraph Shop\nA --> B\nend"],
        ["a press", 'flowchart LR\nA --> B\nclick A "https://example.test"'],
        ["a frame that never closes", "flowchart LR\nA[Call --> B"],
        ["an arrow to nothing", "flowchart LR\nA --> B\nB -->"],
        ["no arrow at all", "flowchart LR\nA[Call]"],
        ["nothing below its header", "flowchart LR"],
    ])("is not read with %s", (_, text) => {
        expect(diagramIn("mermaid", text)).toBeNull();
    });
});
