import { router } from "@inertiajs/vue3";
import { watch } from "vue";

/**
 * Visits an address as soon as the condition holds, on the first look too: a step that waits on something outside
 * the page moves on by itself.
 */
export function visitWhen(condition: () => boolean, href: () => string): void {
    watch(
        condition,
        (isMet) => {
            if (isMet) router.visit(href());
        },
        { immediate: true },
    );
}
