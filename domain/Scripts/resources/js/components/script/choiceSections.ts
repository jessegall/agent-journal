export type ChoiceOption<Value> = { value: Value; label: string; detail?: string; disabled?: boolean };
export type ChoiceSection<Value> = { label?: string; options: readonly ChoiceOption<Value>[] };

/**
 * The section with only the options whose label or detail holds the lowercase query, or none when no option does.
 */
export function narrowedSections<Value>({ options, ...rest }: ChoiceSection<Value>, query: string): ChoiceSection<Value>[] {
    const matching = options.filter((option) => matches(option, query));

    return matching.length > 0 ? [{ ...rest, options: matching }] : [];
}

function matches<Value>(option: ChoiceOption<Value>, query: string): boolean {
    const text = `${option.label} ${option.detail ?? ""}`.toLowerCase();

    return text.includes(query);
}
