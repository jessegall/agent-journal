import { texts } from "@generated/texts";

/** The key of a text that a page in the browser looks up. */
export type TextKey = keyof typeof texts;

/** The text of the key, with each value in the place of its argument, such as :count. */
export function translate(
    key: TextKey,
    values: Record<string, string | number | null | undefined> = {},
): string {
    const names = Object.keys(values).sort((first, second) => second.length - first.length);

    return names.reduce<string>(
        (text, name) => text.replaceAll(`:${name}`, String(values[name] ?? "")),
        texts[key],
    );
}
