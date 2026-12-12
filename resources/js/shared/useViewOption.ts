import { computed, type ComputedRef, type Ref } from "vue";
import { useStoredChoice } from "@shared/useStoredChoice";

/** One question about how something is shown, with its choices and the one the viewer chose. */
export type ViewOption = {
    label: string;
    choices: readonly { key: string; label: string }[];
    chosen: string;
    choose: (key: string) => void;
};

/**
 * A question about how something is shown, kept in the browser under the key. The choices a menu offers are the ones a
 * stored choice is checked with, the first one being the one it starts with.
 */
export function useViewOption<Key extends string>(
    storageKey: string,
    label: string,
    choices: readonly { key: Key; label: string }[],
): { chosen: Ref<Key>; option: ComputedRef<ViewOption> } {
    const chosen = useStoredChoice(
        storageKey,
        choices.map((choice) => choice.key),
    );

    function choose(key: string): void {
        const choice = choices.find((candidate) => candidate.key === key);

        if (choice !== undefined) chosen.value = choice.key;
    }

    return { chosen, option: computed(() => ({ label, choices, chosen: chosen.value, choose })) };
}
