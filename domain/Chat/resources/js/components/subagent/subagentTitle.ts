/**
 * The title of a subagent's work beside its name; none when the subagent is named after that work, as the two would say
 * the same.
 */
export function titleBeside(name: string, title: string | null | undefined): string | null {
    return !title || title.startsWith(name) ? null : title;
}

/** What a subagent is to do, in a few words beside its name: the title of its work, or the first line of it. */
export function jobBeside(name: string, title: string | null | undefined, work: string): string | null {
    const firstLine = work.split("\n").find((line) => line.trim() !== "");

    return titleBeside(name, title) ?? firstLine?.replace(/^[#>*\-\s]+/, "").replaceAll(/[*`]/g, "") ?? null;
}
