import { router, usePage } from "@inertiajs/vue3";
import { computed, ref, shallowRef, watch } from "vue";
import type { DriverMarkData, SpotlightSearchData } from "@/generated/types/core";
import { dateRange } from "@shared/format";
import { translate } from "@shared/translate";
import { useDelayedWork } from "@shared/useDelayedWork";
import { MINIMUM_CHARACTERS, SEARCH_DEBOUNCE_MS } from "@/composables/useSearchResults";

/** How many more texts each read further down asks for. */
export const SHOWN_STEP = 20;

export type SearchMatching = "phrase" | "all" | "any";

/** The period chosen: one that ends today, or one of the viewer's own from a day to a day, written as 2026-12-30. */
export type DateChoice = { type: "today" | "week" | "month" } | { type: "custom"; start: string; end: string };

export type ChosenChat = { value: string; label: string };

export type ChosenWriter = { value: string; name: string; mark: DriverMarkData | null };

export type SearchFilterState = {
    chat: ChosenChat | null;
    match: SearchMatching;
    writer: ChosenWriter | null;
    date: DateChoice | null;
};

/** The words matched as typed, everywhere, by everybody, at any time. */
export function unfiltered(): SearchFilterState {
    return { chat: null, match: "phrase", writer: null, date: null };
}

const NOTHING: SpotlightSearchData = {
    lines: [],
    found: [],
    count: 0,
    isCountCapped: false,
    hasMore: false,
    offers: [],
};

const DAYS_BACK = { today: 0, week: 6, month: 29 };

export const PERIOD_WORDS = {
    today: "core.frontend.spotlight.today",
    week: "core.frontend.spotlight.last_7_days",
    month: "core.frontend.spotlight.last_30_days",
    custom: "core.frontend.spotlight.custom_range",
} as const;

/** What the chip of the period says: its name, or the days of one of the viewer's own. */
export function periodName(date: DateChoice): string {
    if (date.type !== "custom") return translate(PERIOD_WORDS[date.type]);

    const first = date.start || date.end;
    const last = date.end || date.start;

    return dateRange(new Date(`${first}T00:00:00`), new Date(`${last}T00:00:00`), new Date());
}

/**
 * The words and filters of the search box and what the server found for them. The server answers a partial reload of the
 * app context's spotlightSearch prop; a newer read replaces the one on its way, and the answer shown is only that of the
 * words and filters as they stand now. Reading further down keeps what shows until the longer answer is there.
 */
export function useSpotlightSearch() {
    const page = usePage<{ spotlightSearch?: SpotlightSearchData }>();
    const words = ref("");
    const filters = ref<SearchFilterState>(unfiltered());
    const replied = ref("");
    const answer = shallowRef<SpotlightSearchData>(NOTHING);
    const isLoading = ref(false);
    let shownCount = SHOWN_STEP;
    let current = 0;
    let cancelRead: (() => void) | null = null;
    const reading = useDelayedWork(read, SEARCH_DEBOUNCE_MS);

    const typed = computed(() => words.value.trim());
    const isTooShort = computed(() => typed.value.length < MINIMUM_CHARACTERS);
    const isNarrowed = computed(() => {
        const { chat, match, writer, date } = filters.value;

        return chat !== null || match !== "phrase" || writer !== null || date !== null;
    });
    const asked = computed(() => JSON.stringify([typed.value, filterParameters(filters.value)]));
    const isAnswered = computed(() => replied.value === asked.value);
    const search = computed(() => (isAnswered.value ? answer.value : NOTHING));

    function supersede(): void {
        current += 1;
        cancelRead?.();
        cancelRead = null;
    }

    function read(): void {
        supersede();

        const requested = current;
        const key = asked.value;
        isLoading.value = true;

        router.reload({
            only: ["spotlightSearch"],
            data: {
                search: typed.value,
                ...filterParameters(filters.value),
                shown: shownCount,
            },
            preserveUrl: true,
            showProgress: false,
            preserveErrors: true,
            onCancelToken: (token) => (cancelRead = token.cancel),
            onSuccess: () => {
                if (requested === current) {
                    answer.value = page.props.spotlightSearch ?? NOTHING;
                    replied.value = key;
                }
            },
            onFinish: () => {
                if (requested === current) {
                    isLoading.value = false;
                }
            },
        });
    }

    /** Starts over for the words and filters as they stand, at once or once the typing stops. */
    function readAnew(isAtOnce: boolean): void {
        reading.drop();
        supersede();
        shownCount = SHOWN_STEP;

        if (isTooShort.value) {
            isLoading.value = false;

            return;
        }

        isLoading.value = true;

        if (isAtOnce) read();
        else reading.askFor();
    }

    /** Reads further down, when there is more and no read is on its way. */
    function readMore(): void {
        if (!search.value.hasMore || isLoading.value) return;

        shownCount += SHOWN_STEP;
        read();
    }

    /** Forgets the words, the filters and the answer, and drops a read still waiting to start. */
    function reset(): void {
        reading.drop();
        supersede();
        words.value = "";
        filters.value = unfiltered();
        replied.value = "";
        answer.value = NOTHING;
        isLoading.value = false;
        shownCount = SHOWN_STEP;
    }

    watch(typed, () => readAnew(false));
    watch(
        () => JSON.stringify(filterParameters(filters.value)),
        () => readAnew(true),
    );

    return { words, filters, search, isAnswered, isLoading, isNarrowed, isTooShort, readMore, reset };
}

/** The filters as the request sends them; those not chosen are left out. */
function filterParameters(filters: SearchFilterState): Record<string, string> {
    const { chat, match, writer, date } = filters;

    return {
        ...(chat === null ? {} : { in: chat.value }),
        ...(match === "phrase" ? {} : { match }),
        ...(writer === null ? {} : { from: writer.value }),
        ...(date === null ? {} : periodOf(date)),
    };
}

/** The first and last moment of the period, by the viewer's own days. */
function periodOf(date: DateChoice): Record<string, string> {
    if (date.type !== "custom") {
        const first = new Date();

        first.setDate(first.getDate() - DAYS_BACK[date.type]);
        first.setHours(0, 0, 0, 0);

        return { after: first.toISOString() };
    }

    return {
        ...(date.start === "" ? {} : { after: new Date(`${date.start}T00:00:00`).toISOString() }),
        ...(date.end === "" ? {} : { before: new Date(`${date.end}T23:59:59.999`).toISOString() }),
    };
}
