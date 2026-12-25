import { router } from "@inertiajs/vue3";
import { computed, ref, watch, type ComputedRef, type Ref } from "vue";
import type { ReadingHitData, ReadingHitGroupData } from "@/generated/types/core";

/** How many hits of a group show beside those of others. */
const SHOWN = 4;

/** A group as it shows now: its first hits, and how many more it has. */
export type ShownHitGroup = { label: string; hits: ReadingHitData[]; moreCount: number };

/** What a search found, as the reader looks through it. */
export type ReadingHits = {
    /** The label of the one group that shows; blank for all. */
    openGroup: Ref<string>;
    shownGroups: ComputedRef<ShownHitGroup[]>;
    activeHref: ComputedRef<string | undefined>;
    move: (step: 1 | -1) => void;
    run: () => void;
};

/** Which hits show, which is the active one, and the keys that move it and open it. */
export function useReadingHits(groups: () => ReadingHitGroupData[]): ReadingHits {
    const openGroup = ref("");
    const activeAt = ref(0);

    const shownGroups = computed(() => {
        const filled = groups().filter(({ hits }) => hits.length > 0);

        if (filled.length === 1) return filled.map((group) => ({ ...group, moreCount: 0 }));
        if (openGroup.value !== "") {
            return filled.filter(({ label }) => label === openGroup.value).map((group) => ({ ...group, moreCount: 0 }));
        }

        return filled.map(({ label, hits }) => ({
            label,
            hits: hits.slice(0, SHOWN),
            moreCount: Math.max(0, hits.length - SHOWN),
        }));
    });

    const shownHits = computed(() => shownGroups.value.flatMap(({ hits }) => hits));
    const activeHref = computed(() => shownHits.value[activeAt.value]?.href);

    watch([groups, openGroup], () => (activeAt.value = 0));
    watch(groups, (found) => {
        if (!found.some(({ label, hits }) => label === openGroup.value && hits.length > 0)) openGroup.value = "";
    });

    function move(step: 1 | -1): void {
        const count = shownHits.value.length;

        if (count > 0) activeAt.value = (activeAt.value + step + count) % count;
    }

    function run(): void {
        if (activeHref.value !== undefined) router.visit(activeHref.value, { preserveState: true });
    }

    return { openGroup, shownGroups, activeHref, move, run };
}
