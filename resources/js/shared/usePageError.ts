import { usePage } from "@inertiajs/vue3";
import { computed, type ComputedRef } from "vue";

/**
 * The error the page's own error bag holds for a field, or undefined when that field has none.
 */
export function usePageError(field: string): ComputedRef<string | undefined> {
    const page = usePage();

    return computed(() => page.props.errors[field]);
}
