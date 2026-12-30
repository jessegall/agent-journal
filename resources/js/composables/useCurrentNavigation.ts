import { usePage } from "@inertiajs/vue3";
import { computed, type ComputedRef } from "vue";
import { useAppContext } from "@/framework/appContext";
import { pathOf } from "@shared/pathOf";
import type { NavigationPlaceData, NavigationRowData } from "@/generated/types/all";

/** What the sidebar marks: the page by its key or the row by its address, never both. */
export type CurrentNavigation = {
    currentKey: ComputedRef<string | null>;
    currentUrl: ComputedRef<string | null>;
    isCurrentIn: (place: NavigationPlaceData) => boolean;
    holds: (row: NavigationRowData) => boolean;
};

/**
 * Which entry of the sidebar the open page stands under. A row that opens the page, or one below it, comes before the page
 * of the navigation it belongs to, as it is the nearest of the two.
 */
export function useCurrentNavigation(): CurrentNavigation {
    const page = usePage();
    const { navigation, navigationCurrent, navigationRows } = useAppContext();

    const pageKey = computed(() => navigationCurrent.value.at(-1) ?? null);
    const pageUrl = computed(() => navigation.value.items.find((item) => item.key === pageKey.value)?.url ?? null);

    const currentUrl = computed(() => {
        const urls = Object.values(navigationRows.value)
            .flatMap(withRowsUnder)
            .map((row) => row.url)
            .filter((url) => url !== pageUrl.value && opens(url, page.url))
            .sort((one, other) => other.length - one.length);

        return urls[0] ?? null;
    });

    const currentKey = computed(() => (currentUrl.value === null ? pageKey.value : null));

    function isCurrentIn(place: NavigationPlaceData): boolean {
        if (!place.holdsRows) return currentKey.value !== null && navigationCurrent.value.includes(place.key);

        return (navigationRows.value[place.key] ?? []).some(holds);
    }

    /** Whether the row or a row under it is the open one. */
    function holds(row: NavigationRowData): boolean {
        return row.url === currentUrl.value || row.rows.some(holds);
    }

    return { currentKey, currentUrl, isCurrentIn, holds };
}

/** The rows and the rows under them. */
function withRowsUnder(rows: NavigationRowData[]): NavigationRowData[] {
    return rows.flatMap((row) => [row, ...row.rows]);
}

/** Whether the address opens the page shown, or a page below which that stands; one with a query only opens itself. */
function opens(url: string, shown: string): boolean {
    return url === shown || url === pathOf(shown) || pathOf(shown).startsWith(`${url}/`);
}
