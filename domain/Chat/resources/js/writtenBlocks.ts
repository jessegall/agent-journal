import type { WrittenPlaceData } from "@generated/types/chat";

/** A code block a writer typed. */
export interface WrittenCode {
    code: string;
    language: string | null;
    firstLine: number | null;
}

/**
 * A stretch of lines in a message as its writer typed it: quoted ones, without their marks, the writer's own, a code
 * block, or a line that names a place elsewhere.
 */
export interface WrittenBlock {
    text: string;
    isQuote: boolean;
    code?: WrittenCode;
    place?: WrittenPlaceData;
}

const QUOTE_MARK = /^> ?/;
const BLANK_EDGES = /^(\s*\n)+|\s+$/g;
const OPENING = /^(`{3,})([^`]*)$/;
const FIRST_LINE = /(?:^|\s)lines=(\d+)/;

/** The code block that opens at the index, with the index of its last line; nothing when it is never closed. */
function fencedAt(lines: string[], start: number): { code: WrittenCode; end: number } | null {
    const [, fence, info] = OPENING.exec(lines[start]) ?? [];

    if (fence === undefined) return null;

    const end = lines.findIndex(
        (line, index) => index > start && line.startsWith(fence) && line.trim() === "`".repeat(line.trim().length),
    );

    if (end === -1) return null;

    const word = info.trim().split(/\s+/)[0];
    const first = FIRST_LINE.exec(info);
    const code = lines.slice(start + 1, end).join("\n");
    const language = word === "" || word.startsWith("lines=") ? null : word.toLowerCase();

    return { code: { code, language, firstLine: first === null ? null : Number(first[1]) }, end };
}

/** The text in stretches, in their order; blank lines around a stretch are left out once it is more than one. */
export function writtenBlocksOf(text: string, places: WrittenPlaceData[] = []): WrittenBlock[] {
    const blocks: WrittenBlock[] = [];
    const lines = text.split("\n");

    for (let index = 0; index < lines.length; index++) {
        const line = lines[index];
        const fenced = fencedAt(lines, index);
        const place = places.find((named) => named.line === line);

        if (fenced !== null) {
            blocks.push({ text: fenced.code.code, isQuote: false, code: fenced.code });
            index = fenced.end;
        } else if (place !== undefined) {
            blocks.push({ text: line, isQuote: false, place });
        } else {
            addLine(blocks, line);
        }
    }

    if (blocks.every(({ isQuote, code, place }) => !isQuote && !code && !place)) return blocks;

    return blocks
        .map((block) => (block.code ? block : { ...block, text: block.text.replace(BLANK_EDGES, "") }))
        .filter((block) => block.code !== undefined || block.text !== "");
}

function addLine(blocks: WrittenBlock[], line: string): void {
    const isQuote = QUOTE_MARK.test(line);
    const words = line.replace(QUOTE_MARK, "");
    const last = blocks.at(-1);

    if (last && !last.code && !last.place && last.isQuote === isQuote) last.text += `\n${words}`;
    else blocks.push({ text: words, isQuote });
}
