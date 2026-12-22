import { expect, test } from "vitest";
import { joinedHtmlBlocks } from "./textBlocks";
import type { ChatAgentTextData } from "@generated/types/chat";

type TextBlock = ChatAgentTextData["blocks"][number];

const code: TextBlock = { html: null, code: { key: "text-1#1", code: "run();", language: "", menu: {} as never } };

function paragraph(text: string): TextBlock {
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
