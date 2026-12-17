import { router } from "@inertiajs/vue3";

/**
 * Reads the page's prop again for the words searched for, and cancels the read for the words before it.
 */
export function useSearchReload(prop: string): { search: (words: string) => void; cancel: () => void } {
    let cancelRead: (() => void) | null = null;

    function cancel(): void {
        cancelRead?.();
    }

    function search(words: string): void {
        cancel();
        router.reload({
            only: [prop],
            data: { words },
            preserveUrl: true,
            preserveErrors: true,
            onCancelToken: (token) => (cancelRead = token.cancel),
        });
    }

    return { search, cancel };
}
