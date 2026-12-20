import { texts } from "@generated/texts";

/** The key of a text that a page in the browser looks up. */
export type TextKey = keyof typeof texts;

const COUNTED_FORM = /^(?:\{(\d+)\}|\[(\d+),\*\]) /;

/** The text of the key, in its form for the count, with each value in the place of its argument, such as :count. */
export function translate(key: TextKey, values: Record<string, string | number | null | undefined> = {}): string {
    const names = Object.keys(values).sort((first, second) => second.length - first.length);

    return names.reduce<string>(
        (text, name) => text.replaceAll(`:${name}`, String(values[name] ?? "")),
        formFor(texts[key], Number(values.count)),
    );
}

function formFor(text: string, count: number): string {
    if (!COUNTED_FORM.test(text)) return text;

    return (
        text
            .split("|")
            .find((form) => isFormFor(form, count))
            ?.replace(COUNTED_FORM, "") ?? text
    );
}

function isFormFor(form: string, count: number): boolean {
    const [, exact, least] = COUNTED_FORM.exec(form) ?? [];

    return exact === undefined ? count >= Number(least) : count === Number(exact);
}
