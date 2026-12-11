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
    const answered = ref("");
    const isLoading = ref(false);
    let current = 0;
    let timer: ReturnType<typeof setTimeout> | null = null;

    const typed = computed(() => words.value.trim());
    const isTooShort = computed(() => typed.value.length < MINIMUM_CHARACTERS);
    const results = computed(() =>
        answered.value === typed.value ? (page.props.searchResults ?? NO_RESULTS) : NO_RESULTS,
    );

    function stopWaiting(): void {
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
    }

    function read(searched: string): void {
        const requested = ++current;
        isLoading.value = true;

        router.reload({
            only: ["searchResults"],
            data: { search: searched },
            preserveUrl: true,
            showProgress: false,
            onSuccess: () => {
                if (requested === current) {
                    answered.value = searched;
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
        current += 1;
        words.value = "";
        answered.value = "";
        isLoading.value = false;
    }

    watch(typed, (searched) => {
        stopWaiting();

        if (searched.length < MINIMUM_CHARACTERS) {
            current += 1;
            isLoading.value = false;

            return;
        }

        isLoading.value = true;
        timer = setTimeout(() => read(searched), SEARCH_DEBOUNCE_MS);
    });

    onBeforeUnmount(stopWaiting);

    return { words, results, isLoading, isTooShort, reset };
}
