import type { Ref } from "vue";
import type { ActionChoiceData } from "@generated/types/integrations";

/**
 * The ticks of the actions of a service. Each is kept as an exception to all or none of them, so a choice also counts for
 * the actions that are not shown.
 */
export function useActionTicks(chosen: Ref<ActionChoiceData>) {
    function isTicked(key: string): boolean {
        return chosen.value.isAll !== chosen.value.except.includes(key);
    }

    function tick(key: string): void {
        const others = chosen.value.except.filter((excepted) => excepted !== key);
        const isExcepted = others.length !== chosen.value.except.length;

        chosen.value = { ...chosen.value, except: isExcepted ? others : [...others, key] };
    }

    return { isTicked, tick };
}
