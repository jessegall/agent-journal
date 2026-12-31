import { describe, expect, it } from "vitest";
import type { SpotlightItemData } from "@/generated/types/core";
import { firstOfEachType, namePartsOf, spotlightMatches } from "./spotlightMatches";

function line(label: string, type: "page" | "setting" | "action", words: string[] = []): SpotlightItemData {
    return { type, words, item: { label } } as unknown as SpotlightItemData;
}

function labels(lines: SpotlightItemData[]): string[] {
    return lines.map(({ item }) => item.label);
}

describe("spotlightMatches", () => {
    const lines = [
        line("Tasks", "page", ["to do"]),
        line("Notes", "page"),
        line("Theme", "setting"),
        line("New task", "action"),
    ];

    it("finds lines from the first letter at the start of a word, type by type", () => {
        expect(labels(spotlightMatches(lines, "t"))).toEqual(["Tasks", "Theme", "New task"]);
        expect(labels(spotlightMatches(lines, "ask"))).toEqual([]);
        expect(labels(spotlightMatches(lines, "  "))).toEqual([]);
    });

    it("finds a line by its other words, after those found by their name", () => {
        expect(labels(spotlightMatches([...lines, line("Done", "page")], "do"))).toEqual(["Done", "Tasks"]);
    });

    it("puts an action found by its name above settings found only by their description", () => {
        const setting = line("Offline after", "setting", ["the agent of a terminal stops"]);

        expect(labels(spotlightMatches([setting, line("Stop agent", "action")], "stop agent"))).toEqual([
            "Stop agent",
            "Offline after",
        ]);
        expect(labels(spotlightMatches([setting, line("Stop agent", "action")], "stop"))).toEqual([
            "Stop agent",
            "Offline after",
        ]);
    });

    it("keeps the first four of each type", () => {
        const many = ["a1", "a2", "a3", "a4", "a5"].map((label) => line(label, "page"));
        const shown = firstOfEachType([...many, line("a6", "action")], (entry) => entry.type);

        expect(labels(shown)).toEqual(["a1", "a2", "a3", "a4", "a6"]);
    });

    it("marks the letters that found the name", () => {
        expect(namePartsOf("New task", "ta")).toEqual([
            { text: "New ", isFound: false },
            { text: "ta", isFound: true },
            { text: "sk", isFound: false },
        ]);
    });
});
