import { router } from "@inertiajs/vue3";
import { watch } from "vue";

/**
 * Visits an address once, as soon as the condition holds, on the first look too: a step that waits on something outside
 * the page moves on by itself. The page keeps a link to the same address for a visit that was stopped.
 */
export function visitWhen(condition: () => boolean, href: () => string): void {
    let isVisited = false;

    watch(
        condition,
        (isMet) => {
            if (!isMet || isVisited) return;

            isVisited = true;
            router.visit(href());
        },
        { immediate: true },
    );
}
