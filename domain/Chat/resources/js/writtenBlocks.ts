/** A stretch of lines in a message as its writer typed it: quoted ones, without their marks, or the writer's own. */
export interface WrittenBlock {
    text: string;
    isQuote: boolean;
}

const QUOTE_MARK = /^> ?/;
const BLANK_EDGES = /^(\s*\n)+|\s+$/g;

/** The text in stretches of quoted and other lines, in their order; blank lines around a stretch are left out. */
export function writtenBlocksOf(text: string): WrittenBlock[] {
    const blocks: WrittenBlock[] = [];

    for (const line of text.split("\n")) {
        const isQuote = QUOTE_MARK.test(line);
        const words = line.replace(QUOTE_MARK, "");
        const last = blocks.at(-1);

        if (last?.isQuote === isQuote) last.text += `\n${words}`;
        else blocks.push({ text: words, isQuote });
    }

    if (!blocks.some(({ isQuote }) => isQuote)) return blocks;

    return blocks
        .map((block) => ({ ...block, text: block.text.replace(BLANK_EDGES, "") }))
        .filter(({ text: words }) => words !== "");
}
