/**
 * What a field of a creation form holds: a text, the chosen values, a list of entries, or files.
 */
export type CreationValue = string | string[] | Record<string, string>[] | File[];
