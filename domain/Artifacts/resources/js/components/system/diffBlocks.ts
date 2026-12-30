import type { RuleLineData } from "@generated/types/artifacts";

/** A part of the changed rules: a line that shows, or how many lines that did not change stand there. */
export type DiffBlock = { line: RuleLineData } | { same: number };

/** The changed lines with the headings they stand under; every other run of unchanged lines is counted. */
export function diffBlocks(lines: readonly RuleLineData[]): DiffBlock[] {
    const kept = new Set<number>();
    let heading = -1;

    lines.forEach((line, at) => {
        if (line.type === "heading") heading = at;
        if (line.change === null) return;

        kept.add(at);

        if (heading >= 0) kept.add(heading);
    });

    const blocks: DiffBlock[] = [];
    let same = 0;

    lines.forEach((line, at) => {
        if (!kept.has(at)) {
            same += 1;

            return;
        }

        if (same > 0) blocks.push({ same });

        same = 0;
        blocks.push({ line });
    });

    if (same > 0) blocks.push({ same });

    return blocks;
}
