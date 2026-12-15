import { router, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import type { SearchResultData } from "@/generated/types/all";

/**
 * The milliseconds the search waits after the last keystroke before it reads.
 */
export const SEARCH_DEBOUNCE_MS = 200;

/**
 * The fewest characters worth a search; shorter words list nothing.
 */
export const MINIMUM_CHARACTERS = 2;

/**
 * What the palette lists while the server has answered no search, or one for other words.
 */
const NO_RESULTS: SearchResultData[] = [];

/**
 * The words typed into the search palette and the records the server found for them. The server answers a partial
 * reload of the app context's searchResults prop with the words in the request; a newer reload replaces the one on its
 * way, and the results shown are only those that answer the words as they stand now.
 */
export function useSearchResults() {
    const page = usePage<{ searchResults?: SearchResultData[] }>();
    const words = ref("");
    const replied = ref("");
    const isLoading = ref(false);
    const shownResults = ref<SearchResultData[]>(NO_RESULTS);
    let current = 0;
    let cancelRead: (() => void) | null = null;
    let timer: ReturnType<typeof setTimeout> | null = null;

    const typed = computed(() => words.value.trim());
    const isTooShort = computed(() => typed.value.length < MINIMUM_CHARACTERS);
    const results = computed(() => (replied.value === typed.value ? shownResults.value : NO_RESULTS));

    function supersede(): void {
        current += 1;
        cancelRead?.();
        cancelRead = null;
    }

    function stopWaiting(): void {
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
    }

    function read(searched: string): void {
        supersede();

        const requested = current;
        isLoading.value = true;

        router.reload({
            only: ["searchResults"],
            data: { search: searched },
            preserveUrl: true,
            showProgress: false,
            preserveErrors: true,
            onCancelToken: (token) => (cancelRead = token.cancel),
            onSuccess: () => {
                if (requested === current) {
                    shownResults.value = page.props.searchResults ?? NO_RESULTS;
                    replied.value = searched;
                }
            },
            onFinish: () => {
                if (requested === current) {
                    isLoading.value = false;
                }
            },
        });
    }

    /**
     * Forgets the words and the answer, and drops a read still waiting to start.
     */
    function reset(): void {
        stopWaiting();
        supersede();
        words.value = "";
        replied.value = "";
        shownResults.value = NO_RESULTS;
        isLoading.value = false;
    }

    watch(typed, (searched) => {
        stopWaiting();

        supersede();

        if (searched.length < MINIMUM_CHARACTERS) {
            isLoading.value = false;

            return;
        }

        isLoading.value = true;
        timer = setTimeout(() => read(searched), SEARCH_DEBOUNCE_MS);
    });

    onBeforeUnmount(stopWaiting);

    return { words, results, isLoading, isTooShort, reset };
}
