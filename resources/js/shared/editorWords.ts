import { inject, provide, ref, type InjectionKey, type Ref } from "vue";
import type { QuotedWords } from "@shared/quotedWords";

/**
 * What a panel and the text beside it say to each other: the words chosen in the text, those the panel is about, and the
 * ones to go to.
 */
export interface EditorWords {
    quote: Ref<QuotedWords | null>;
    marked: Ref<QuotedWords[]>;
    pointed: Ref<string | null>;
    show: (words: QuotedWords) => void;
}

const EDITOR_WORDS: InjectionKey<EditorWords> = Symbol("editor words");

export function provideEditorWords(show: (words: QuotedWords) => void): EditorWords {
    const words: EditorWords = { quote: ref(null), marked: ref([]), pointed: ref(null), show };

    provide(EDITOR_WORDS, words);

    return words;
}

/** The words of the text this panel stands beside; a panel without a text gets words nobody reads. */
export function useEditorWords(): EditorWords {
    return inject(
        EDITOR_WORDS,
        () => ({ quote: ref(null), marked: ref([]), pointed: ref(null), show: () => {} }),
        true,
    );
}
