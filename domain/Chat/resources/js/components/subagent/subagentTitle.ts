/** What a subagent is to do: the title of its work, or the first line of it when the title is among the words above. */
export function jobBelow(wordsAbove: string, title: string | null | undefined, work: string): string | null {
    if (title && !wordsAbove.includes(title)) return title;

    const firstLine = work.split("\n").find((line) => line.trim() !== "");

    return firstLine?.replace(/^[#>*\-\s]+/, "").replaceAll(/[*`]/g, "") ?? null;
}
