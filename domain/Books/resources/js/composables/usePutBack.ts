import { useForm, type InertiaForm } from "@inertiajs/vue3";
import type { BookPageDeletionData } from "@generated/types/books";

/**
 * The way to put a deleted page back in its book, where the reader stays.
 */
export function usePutBack(deletion: () => BookPageDeletionData): {
    form: InertiaForm<Record<string, never>>;
    putBack: () => void;
} {
    const form = useForm<Record<string, never>>({});

    function putBack(): void {
        form.post(deletion().putBackHref, { preserveState: true, preserveScroll: true });
    }

    return { form, putBack };
}
