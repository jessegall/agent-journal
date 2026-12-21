/**
 * The title of a subagent's work beside its name; none when the subagent is named after that work, as the two would say
 * the same.
 */
export function titleBeside(name: string, title: string | null | undefined): string | null {
    return !title || title.startsWith(name) ? null : title;
}
