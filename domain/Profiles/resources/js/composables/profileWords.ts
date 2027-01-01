import { inject, provide } from "vue";
import { translate, type TextKey } from "@shared/translate";

/** Each word a page gives in place of the journal's, by its key under profiles.frontend. */
export type ProfileWords = Record<string, string>;

type Word = (key: string, values?: Record<string, string | number | null | undefined>) => string;

const KEY = Symbol("profileWords");

/** Gives the words of a page to every part of the profile form below. */
export function provideProfileWords(words: () => ProfileWords | undefined): void {
    provide(KEY, words);
}

/** The word of a key, the page's own when it gave one. */
export function useProfileWords(): Word {
    const words = inject<() => ProfileWords | undefined>(KEY, () => undefined);

    return (key, values = {}) => {
        const own = words()?.[key];
        if (own === undefined) return translate(`profiles.frontend.${key}` as TextKey, values);

        return Object.entries(values).reduce(
            (text, [name, value]) => text.replaceAll(`:${name}`, String(value ?? "")),
            own,
        );
    };
}
