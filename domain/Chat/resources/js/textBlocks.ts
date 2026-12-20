import type { ChatAgentTextData } from "@generated/types/chat";

type TextBlocks = ChatAgentTextData["blocks"];

/**
 * The blocks with those of HTML that follow each other made one, as a finished message has them.
 */
export function joinedHtmlBlocks(blocks: TextBlocks): TextBlocks {
    const joined: TextBlocks = [];

    for (const block of blocks) {
        const last = joined.at(-1);

        if (last?.html && block.html) joined.splice(-1, 1, { ...last, html: `${last.html}\n${block.html}` });
        else joined.push(block);
    }

    return joined;
}
