/**
 * The id of an option in a list box, from the list's id and the option's place among all of the list's options, so
 * a search field can name the active one whatever the search shows.
 */
export function optionIdIn<Value>(listId: string, options: readonly { value: Value }[], value: Value): string {
    const position = options.findIndex((each) => each.value === value);

    return `${listId}-${position}`;
}
