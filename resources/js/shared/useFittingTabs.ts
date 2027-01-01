import { nextTick, onBeforeUnmount, onMounted, onUpdated, ref, watch, type Ref } from "vue";

/** A tab of a band: whether it always shows, and how long ago it was opened, the highest longest ago. */
export type FittedTab = { key: string; isKept: boolean; rank: number };

const NUMBER_WIDTH = 52;
const UNKNOWN_TAB_WIDTH = 150;
const TAB_GAP = 2;

/**
 * The keys of the tabs that do not fit in the band, the ones opened longest ago first, with room left for the number that
 * stands in their place and for what else the band holds. Each tab in the band carries its key as data-tab-key.
 */
export function useFittingTabs(
    band: Readonly<Ref<HTMLElement | null>>,
    tabs: () => FittedTab[],
    reserved: () => number,
): Ref<string[]> {
    const hiddenKeys = ref<string[]>([]);
    const bandWidth = ref(0);
    const widths = new Map<string, number>();
    const observer = new ResizeObserver(measureBand);

    watch(
        () =>
            tabs()
                .map(({ key, isKept, rank }) => `${key}:${isKept}:${rank}`)
                .join(),
        fit,
    );
    watch(bandWidth, fit);

    onMounted(() => {
        if (band.value === null) return;

        observer.observe(band.value);
        remember();
        measureBand();
    });
    onUpdated(remember);
    onBeforeUnmount(() => observer.disconnect());

    function measureBand(): void {
        bandWidth.value = Math.max(0, (band.value?.clientWidth ?? 0) - reserved());
    }

    function remember(): void {
        for (const element of band.value?.querySelectorAll<HTMLElement>("[data-tab-key]") ?? []) {
            widths.set(element.dataset.tabKey ?? "", element.offsetWidth);
        }
    }

    function widthOf(key: string): number {
        return (widths.get(key) ?? UNKNOWN_TAB_WIDTH) + TAB_GAP;
    }

    function fit(): void {
        const total = (keys: string[]) => keys.reduce((sum, key) => sum + widthOf(key), 0);
        const shown = tabs().map(({ key }) => key);
        const hidden: string[] = [];

        const oldestFirst = tabs()
            .filter(({ isKept }) => !isKept)
            .sort((one, other) => other.rank - one.rank);

        if (bandWidth.value > 0 && total(shown) > bandWidth.value) {
            for (const { key } of oldestFirst) {
                if (total(shown) + NUMBER_WIDTH <= bandWidth.value) break;

                shown.splice(shown.indexOf(key), 1);
                hidden.push(key);
            }
        }

        hiddenKeys.value = hidden;
        void nextTick(remember);
    }

    return hiddenKeys;
}
