import { router } from "@inertiajs/vue3";
import type { VisitOptions } from "@inertiajs/core";
import { ref, watch, type Ref } from "vue";
import type { ChildPageTabData } from "@/generated/types/core";

/**
 * The tab a page of tabs shows chosen: it follows the tab the page was rendered at, and choosing another visits that
 * tab's own address, since each tab is a page of its own.
 */
export function useTabPages(
    tab: () => string,
    tabs: () => readonly ChildPageTabData[],
    options: VisitOptions = {},
): Ref<string> {
    const chosen = ref(tab());

    watch(tab, (rendered) => (chosen.value = rendered));

    watch(chosen, (key) => {
        const picked = tabs().find((candidate) => candidate.key === key);

        if (key !== tab() && picked !== undefined) router.visit(picked.href, { preserveScroll: true, ...options });
    });

    return chosen;
}
