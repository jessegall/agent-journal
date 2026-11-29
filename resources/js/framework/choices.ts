/**
 * The chosen ids with one more chosen, or one fewer when it is no longer chosen; the order of the others is kept.
 */
export function withChoice(chosen: Iterable<string>, id: string, isChosen: boolean): string[] {
    const others = [...chosen].filter((each) => each !== id);

    return isChosen ? [...others, id] : others;
}
