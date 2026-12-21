/**
 * The title of a subagent's work beside its name; none when the subagent is named after that work, as the two would say
 * the same.
 */
export function titleBeside(name: string, title: string | null | undefined): string | null {
    return !title || title.startsWith(name) ? null : title;
}

/** What a subagent is to do: the title of its work, or the first line of it when the title is among the words above. */
export function jobBelow(wordsAbove: string, title: string | null | undefined, work: string): string | null {
    if (title && !wordsAbove.includes(title)) return title;

    const firstLine = work.split("\n").find((line) => line.trim() !== "");

    return firstLine?.replace(/^[#>*\-\s]+/, "").replaceAll(/[*`]/g, "") ?? null;
}
