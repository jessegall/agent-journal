import { onMounted, ref, watch, type Ref } from "vue";
import { keepStored, readStored } from "@shared/browserStorage";

/**
 * One of a few choices, kept in the browser under the key so the viewer finds it again; read once mounted, and its
 * first choice until then or when nothing valid is stored.
 */
export function useStoredChoice<Choice extends string>(key: string, choices: readonly Choice[]): Ref<Choice> {
    const [firstChoice] = choices;
    const choice = ref(firstChoice) as Ref<Choice>;

    onMounted(() => {
        const stored = readStored("local", key);
        const storedChoice = choices.find((candidate) => candidate === stored);

        if (storedChoice !== undefined) choice.value = storedChoice;
    });

    watch(choice, (chosen) => keepStored("local", key, chosen));

    return choice;
}
