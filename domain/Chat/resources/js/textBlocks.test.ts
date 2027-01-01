import { expect, test } from "vitest";
import { joinedHtmlBlocks } from "./textBlocks";
import type { TextBlockData } from "@generated/types/core";

const code: TextBlockData = {
    html: null,
    code: { key: "text-1#1", code: "run();", language: "", firstLine: null, menu: {} as never },
};

function paragraph(text: string): TextBlockData {
    return { html: `<p>${text}</p>`, code: null };
}

test("paragraphs in a row become one block, and a code block stays apart", () => {
    const blocks = [paragraph("one"), paragraph("two"), code, code, paragraph("three")];

    expect(joinedHtmlBlocks(blocks)).toEqual([
        { html: "<p>one</p>\n<p>two</p>", code: null },
        code,
        code,
        paragraph("three"),
    ]);
    expect(joinedHtmlBlocks([])).toEqual([]);
});
