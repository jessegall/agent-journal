import { expect, it } from "vitest";
import { indentOf, languageLabelOf } from "./fileFacts";

it("tells what a text is indented with", () => {
    expect(indentOf("a {\n    b {\n        c\n    }\n}")).toEqual({ type: "spaces", count: 4 });
    expect(indentOf("/**\n * a\n */\na:\n  b: 1")).toEqual({ type: "spaces", count: 2 });
    expect(indentOf("a\n\tb")).toEqual({ type: "tabs" });
    expect(indentOf("a\nb")).toBeNull();
});

it("names the language of a file", () => {
    expect(languageLabelOf("refund.ts")).toBe("TypeScript");
    expect(languageLabelOf("refund.unknown-ending")).toBeNull();
});
