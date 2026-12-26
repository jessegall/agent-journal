import type { WrittenArrow, WrittenFlow } from "@components/reading/flowDiagram";

/** An arrow between two names, with or without a word on it: `->`, `-->` or `-yes->`. */
const ARROW = /\s+-(?:-|\s*([^>\s-][^>]*?)\s*-)?>\s+/;

/**
 * What lines of names with arrows between them say, such as `Enough minutes? -yes-> Parts in stock?`. A name that ends
 * with a question mark is a question.
 */
export function arrowLinesOf(lines: string[]): WrittenFlow {
    const names: WrittenFlow["names"] = new Map();
    const arrows: WrittenArrow[] = [];
    let isWhole = true;

    for (const line of lines.filter((written) => written !== "")) {
        const [first, ...rest] = line.split(ARROW);

        if (rest.length === 0) {
            isWhole = false;

            continue;
        }

        let from = first;

        note(from);

        for (let at = 0; at < rest.length; at += 2) {
            const to = rest[at + 1];

            note(to);
            arrows.push({ from, to, label: rest[at] ?? "", hasHead: true });
            from = to;
        }
    }

    return { names, arrows, goesDown: false, isWhole };

    function note(name: string): void {
        names.set(name, { name, isQuestion: name.endsWith("?") });
    }
}
