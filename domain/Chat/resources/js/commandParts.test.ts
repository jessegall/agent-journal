import { describe, expect, it } from "vitest";
import { commandPartsOf, SINGLE_ARGUMENT_LIMIT } from "./commandParts";

function movingParts(before: string, after: string): string[] {
    const kept = new Set(commandPartsOf(before).map(({ key }) => key));

    return commandPartsOf(after)
        .filter(({ key }) => !kept.has(key))
        .map(({ text }) => text);
}

describe("commandPartsOf", () => {
    it("moves only the arguments that differ at their place", () => {
        expect(movingParts("status chat.php", "model agents.php")).toEqual(["model", "agents.php"]);
        expect(movingParts("status chat.php", "status agents.php")).toEqual(["agents.php"]);
        expect(movingParts("status chat.php", "status chat.php")).toEqual([]);
    });

    it("takes everything after the first arguments as one part", () => {
        const words = Array.from({ length: SINGLE_ARGUMENT_LIMIT + 3 }, (_, index) => `w${index}`);

        expect(commandPartsOf(words.join(" "))).toHaveLength(SINGLE_ARGUMENT_LIMIT + 1);
        expect(commandPartsOf("")).toEqual([]);
    });
});
