import { ref, type Ref } from "vue";
import { useHostValues } from "@shared/useHostValues";

/**
 * Reads a value of the page or the open dialog again for the words searched for, cancels the read for the words before it, and says whether a
 * read is on its way.
 */
export function useSearchReload(propertyName: string): {
    search: (words: string) => void;
    cancel: () => void;
    isSearching: Ref<boolean>;
} {
    const host = useHostValues();
    let cancelRead: (() => void) | null = null;
    const isSearching = ref(false);

    function cancel(): void {
        cancelRead?.();
    }

    function search(words: string): void {
        cancel();
        host.reload({
            only: [propertyName],
            data: { words },
            preserveUrl: true,
            preserveErrors: true,
            onCancelToken: (token) => (cancelRead = token.cancel),
            onStart: () => (isSearching.value = true),
            onFinish: () => (isSearching.value = false),
        });
    }

    return { search, cancel, isSearching };
}
