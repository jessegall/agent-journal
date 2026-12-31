import type { Text } from "@codemirror/state";
import type { FoldRange } from "./importFolds";

/** The most lines one block is followed over, so that a long file costs no more than a short one. */
const LONGEST_BLOCK = 5_000;

/** The blocks already looked for in a text, so that scrolling looks for none twice. */
const found = new WeakMap<Text, Map<number, FoldRange | null>>();

/** The block of deeper indented lines under the line, for a language without a syntax tree. */
export function indentedBlock(doc: Text, lineStart: number): FoldRange | null {
    const blocks = found.get(doc) ?? new Map<number, FoldRange | null>();

    found.set(doc, blocks);

    if (!blocks.has(lineStart)) blocks.set(lineStart, blockUnder(doc, lineStart));

    return blocks.get(lineStart)!;
}

function blockUnder(doc: Text, lineStart: number): FoldRange | null {
    const first = doc.lineAt(lineStart);
    const base = indentOf(first.text);

    if (base === null) return null;

    let last = first;

    for (let number = first.number + 1; number <= doc.lines; number++) {
        const line = doc.line(number);
        const indent = indentOf(line.text);

        if (indent === null) continue;

        if (indent <= base) {
            const closes = indent === base && /^\s*[)\]}]/.test(line.text);

            return last === first ? null : { from: first.to, to: closes ? line.from + indent : last.to };
        }

        if (number - first.number > LONGEST_BLOCK) return null;

        last = line;
    }

    return last === first ? null : { from: first.to, to: last.to };
}

/** How far a line is indented; none for a blank one. */
function indentOf(text: string): number | null {
    const indent = text.search(/\S/);

    return indent === -1 ? null : indent;
}
