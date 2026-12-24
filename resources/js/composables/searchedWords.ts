import { computed, inject, provide, ref, type InjectionKey, type Ref } from "vue";

const searchedWordsKey: InjectionKey<Readonly<Ref<string>>> = Symbol("searched-words");

/** Gives the words searched for to every part below that marks them in its texts. */
export function provideSearchedWords(words: () => string): void {
    provide(searchedWordsKey, computed(words));
}

/** The words to mark in a text; blank where nothing is searched for. */
export function useSearchedWords(): Readonly<Ref<string>> {
    return inject(searchedWordsKey, ref(""));
}
