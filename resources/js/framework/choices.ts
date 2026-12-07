/**
 * The chosen ids with one more chosen, or one fewer when it is no longer chosen; the order of the others is kept.
 */
export function withChoice(selected: Iterable<string>, id: string, isSelected: boolean): string[] {
    const others = [...selected].filter((each) => each !== id);

    return isSelected ? [...others, id] : others;
}
