import { computed, type ComputedRef } from "vue";
import { useAppContext } from "@/framework/appContext";

/**
 * The browser tab's title of a page: the page's own title and the journal's name as its settings give it, or the name
 * alone for a page with no title.
 */
export function useDocumentTitle(title: () => string | null | undefined): ComputedRef<string> {
    const { installation } = useAppContext();

    return computed(() => {
        const pageTitle = title();

        return pageTitle ? `${pageTitle} - ${installation.value.name}` : installation.value.name;
    });
}
