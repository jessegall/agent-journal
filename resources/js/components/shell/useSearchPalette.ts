import { onBeforeUnmount, ref } from "vue";
import { useHttp } from "@inertiajs/vue3";
import { onPurge } from "@/composables/protectedView";
import { hits as searchHits, sources as searchSources } from "@/routes/search";
import type { PaletteHitData, PaletteSearchData, PaletteSourceData, PaletteSourcesData, SearchInput } from "@/types/generated";

/**
 * The header the searched words travel in, so they stay out of the address and the request log; the server reads it
 * as PaletteSearchRequest::WORDS_HEADER.
 */
const WORDS_HEADER = "X-Journal-Search-Words";

/**
 * The milliseconds the palette waits after the last keystroke before it searches.
 */
export const SEARCH_DEBOUNCE_MS = 200;

/**
 * The fewest characters the palette searches for; shorter words read only the hints and the scope picker.
 */
export const MINIMUM_CHARACTERS = 2;

/**
 * The answers in a row a pending search may advance through without a new hit before the palette stops asking.
 */
export const STALLED_REPLIES = 3;

/**
 * The statuses whose continuation the palette follows by itself, one read after another, while it is open.
 */
const ADVANCING = ["pending"];

/**
 * The palette's reads of the common search, from their own routes through Inertia's useHttp: the scope picker's sources
 * for a prefix, and a search for words within a scope, the words in a header. A newer read cancels the one still on
 * its way, and an answer that arrives after the palette closed is dropped.
 */
export function useSearchPalette() {
    const words = ref("");
    const within = ref<PaletteSourceData | null>(null);
    const reply = ref<PaletteSearchData | null>(null);
    const hits = ref<PaletteHitData[]>([]);
    const added = ref(0);
    const sources = ref<PaletteSourceData[]>([]);
    const loading = ref(false);
    const failed = ref(false);
    let current = 0;
    let currentSources = 0;
    let timer: ReturnType<typeof setTimeout> | null = null;
    // A value left out is not sent, so the route reads it as absent.
    const searching = useHttp<{ within: string | null; limit: number | null; continuation: string | null }, PaletteSearchData>(
        { within: null, limit: null, continuation: null },
    ).transform(withoutEmptyValues);
    const offering = useHttp<{ prefix: string }, PaletteSourcesData>({ prefix: "" }).transform(withoutEmptyValues);

    function next(): number {
        current += 1;

        return current;
    }

    function cancel(): void {
        next();
        searching.cancel();

        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }

        loading.value = false;
    }

    function readSources(prefix: string): void {
        currentSources += 1;
        const requested = currentSources;
        offering.cancel();
        offering.prefix = prefix;
        void offering.get(searchSources().url, {
            onSuccess: (found) => {
                if (requested === currentSources) sources.value = found.sources;
            },
        });
    }

    function firstPage(): SearchInput {
        return {
            query: words.value,
            within: within.value?.key ?? null,
            limit: null,
            continuation: null,
        };
    }

    // A continued read carries the words of its search, which the server requires and the continuation already holds.
    function nextPage(continuation: string): SearchInput {
        return { ...firstPage(), continuation };
    }

    /**
     * Reads one page of the search; a continuation the server no longer reads starts again from the first page.
     */
    async function read(input: SearchInput, appending: boolean, idle = 0): Promise<void> {
        const requested = next();
        loading.value = true;
        failed.value = false;
        searching.cancel();
        searching.within = input.within;
        searching.limit = input.limit;
        searching.continuation = input.continuation;

        await searching.get(searchHits().url, {
            headers: { [WORDS_HEADER]: encodeURIComponent(input.query) },
            onSuccess: (found) => {
                if (requested === current) take(found, appending, requested, idle);
            },
            onHttpException: () => {
                if (requested === current) restart(input, requested);

                return false;
            },
            onNetworkError: () => {
                if (requested === current) failed.value = true;

                return false;
            },
            onFinish: () => {
                if (requested === current) loading.value = false;
            },
        });
    }

    function take(found: PaletteSearchData, appending: boolean, requested: number, idle: number): void {
        reply.value = found;
        hits.value = appending ? [...hits.value, ...found.hits] : found.hits;
        added.value = found.hits.length;
        advance(found, requested, found.hits.length === 0 ? idle + 1 : 0);
    }

    /**
     * Reads the first page again after the server refused a continuation; a refused first page shows the empty result.
     */
    function restart(input: SearchInput, requested: number): void {
        if (input.continuation === null) {
            reply.value = null;
            hits.value = [];
            added.value = 0;

            return;
        }

        if (requested === current) {
            void read(firstPage(), false);
        }
    }

    /**
     * Follows a pending answer's continuation by itself, one read after another, while this read is still the current
     * one; it stops once the answers stall without a new hit.
     */
    function advance(found: PaletteSearchData, requested: number, idle: number): void {
        if (!ADVANCING.includes(found.status) || found.continuation === null || idle >= STALLED_REPLIES) {
            return;
        }

        if (requested === current) {
            void read(nextPage(found.continuation), true, idle);
        }
    }

    /**
     * Searches the words after the debounce, superseding any read still on its way.
     */
    function searchSoon(): void {
        cancel();

        timer = setTimeout(() => {
            timer = null;
            void read(firstPage(), false);
        }, SEARCH_DEBOUNCE_MS);
    }

    /**
     * Reads the next page of the search the last answer continues.
     */
    function continueSearch(continuation: string): Promise<void> {
        return read(nextPage(continuation), true);
    }

    /**
     * Searches the same words again with a scope the server offered, or across every source.
     */
    function searchWithin(source: PaletteSourceData | null): void {
        within.value = source;
        searchSoon();
    }

    function reset(): void {
        cancel();
        currentSources += 1;
        words.value = "";
        within.value = null;
        reply.value = null;
        hits.value = [];
        added.value = 0;
        failed.value = false;
    }

    /**
     * Drops what the palette shows when the protected view is purged, and searches the same words again.
     */
    function reload(): void {
        sources.value = [];
        reply.value = null;
        hits.value = [];
        added.value = 0;

        if (words.value.trim().length >= MINIMUM_CHARACTERS) {
            searchSoon();
        }
    }

    onBeforeUnmount(onPurge(reload));

    return {
        words,
        within,
        answer: reply,
        hits,
        added,
        sources,
        loading,
        failed,
        readSources,
        searchSoon,
        continueSearch,
        searchWithin,
        cancel,
        reset,
    };
}

function withoutEmptyValues<T extends object>(data: T): Partial<T> {
    return Object.fromEntries(Object.entries(data).filter(([, value]) => value !== null && value !== "")) as Partial<T>;
}
