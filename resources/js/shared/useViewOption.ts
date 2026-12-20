import { computed, type ComputedRef, type Ref } from "vue";
import type { SelectChoice } from "@components/form/Select.vue";
import { useStoredChoice } from "@shared/useStoredChoice";

/** One setting of how something is shown, with its choices and the one the viewer chose. */
export type ViewOption = {
    label: string;
    choices: readonly SelectChoice<string>[];
    chosen: string;
    choose: (value: string) => void;
};

/**
 * A setting of how something is shown, kept in the browser under the key. The choices a menu offers are the ones a
 * stored choice is checked with, the first one being the one it starts with.
 */
export function useViewOption<Value extends string>(
    storageKey: string,
    label: string,
    choices: readonly SelectChoice<Value>[],
): { chosen: Ref<Value>; option: ComputedRef<ViewOption> } {
    const chosen = useStoredChoice(
        storageKey,
        choices.map((choice) => choice.value),
    );

    function choose(value: string): void {
        const choice = choices.find((candidate) => candidate.value === value);

        if (choice !== undefined) chosen.value = choice.value;
    }

    return { chosen, option: computed(() => ({ label, choices, chosen: chosen.value, choose })) };
}
