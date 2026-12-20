import { computed, inject, provide, ref, type InjectionKey, type Ref } from "vue";

const markedWordsKey: InjectionKey<Readonly<Ref<string>>> = Symbol("marked-words");

/** Gives the words searched for to every part below that marks them in its texts. */
export function provideMarkedWords(words: () => string): void {
    provide(markedWordsKey, computed(words));
}

/** The words to mark in a text; blank where nothing is searched for. */
export function useMarkedWords(): Readonly<Ref<string>> {
    return inject(markedWordsKey, ref(""));
}
