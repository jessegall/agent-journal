// @vitest-environment happy-dom
import { expect, it } from "vitest";
import { linkedPieces, wordsOfLinked } from "./linkedText";

it("reads the records a text names as links, and leaves every other word and line as it is", () => {
    const href = `${window.location.origin}/tasks/a`;
    const other = "and [doc](https://example.com/x),\n[ ] (left)";
    const text = `Done: [task 12](${href}) ${other}`;

    expect(linkedPieces(text).filter((piece) => piece.href)).toEqual([{ text: "task 12", href }]);
    expect(wordsOfLinked(text)).toBe(`Done: task 12 ${other}`);
});
