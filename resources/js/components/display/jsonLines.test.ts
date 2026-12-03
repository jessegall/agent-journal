import { describe, expect, it } from "vitest";
import { jsonLines, textOfLines } from "@components/display/jsonLines";

describe("jsonLines", () => {
    it("indents JSON and names each piece: keys, strings, numbers, literals and punctuation", () => {
        const lines = jsonLines('{"task":7,"title":"Fix","done":false,"plan":null}');

        expect(lines).toHaveLength(6);
        expect(lines[1]).toEqual([
            { text: "  ", type: "plain" },
            { text: '"task"', type: "key" },
            { text: ":", type: "punctuation" },
            { text: " ", type: "plain" },
            { text: "7", type: "number" },
            { text: ",", type: "punctuation" },
        ]);
        expect(lines[2]?.map((piece) => piece.type)).toContain("string");
        expect(lines[3]?.find((piece) => piece.text === "false")?.type).toBe("literal");
        expect(lines[4]?.find((piece) => piece.text === "null")?.type).toBe("literal");
    });

    it("keeps text that is no JSON as it came, all plain, and copies the indented text", () => {
        expect(jsonLines("not json\nat all")).toEqual([
            [{ text: "not json", type: "plain" }],
            [{ text: "at all", type: "plain" }],
        ]);
        expect(textOfLines(jsonLines('{"task":7}'))).toBe('{\n  "task": 7\n}');
    });
});
