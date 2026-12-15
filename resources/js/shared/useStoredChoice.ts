import { onBeforeUnmount, onMounted, ref, watch, type Ref } from "vue";
import { keepStored, readStored } from "@shared/browserStorage";

/** The event a choice made elsewhere on the page, such as in a menu, is sent with. */
const CHOSEN = "stored-choice";

/** A choice made elsewhere on the page: the key it is kept under and the choice. */
type ChosenDetail = { key: string; choice: string };

/**
 * One of a few choices, kept in the browser under the key so the viewer finds it again; read once mounted, and its
 * first choice until then or when nothing valid is stored. A choice made elsewhere on the page under the same key is
 * taken too.
 */
export function useStoredChoice<Choice extends string>(key: string, choices: readonly Choice[]): Ref<Choice> {
    const [firstChoice] = choices;
    const choice = ref(firstChoice) as Ref<Choice>;

    function take(stored: string | null): void {
        const storedChoice = choices.find((candidate) => candidate === stored);

        if (storedChoice !== undefined) choice.value = storedChoice;
    }

    function takeChosen(event: Event): void {
        const detail = (event as CustomEvent<ChosenDetail>).detail;

        if (detail.key === key) take(detail.choice);
    }

    onMounted(() => {
        take(readStored("local", key));
        window.addEventListener(CHOSEN, takeChosen);
    });

    onBeforeUnmount(() => window.removeEventListener(CHOSEN, takeChosen));

    watch(choice, (chosen) => keepStored("local", key, chosen));

    return choice;
}

/** Makes the choice kept under the key, for every part of the page that shows it. */
export function chooseStored(key: string, choice: string): void {
    const detail: ChosenDetail = { key, choice };

    keepStored("local", key, choice);
    window.dispatchEvent(new CustomEvent(CHOSEN, { detail }));
}
