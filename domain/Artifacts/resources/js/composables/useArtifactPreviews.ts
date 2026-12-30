import { usePage } from "@inertiajs/vue3";
import { computed, nextTick, onBeforeUnmount, shallowReactive, watch } from "vue";
import { dropFromTab, keepWithTab } from "@shared/tabProps";
import { useTabReads } from "@shared/useTabReads";
import type { ArtifactPreviewPageData, ArtifactPreviewsPropsData } from "@generated/types/artifacts";

const PREVIEWS = "artifactPreviews";

/** The key each open card shows now, so that one card never drops what another still shows. */
const wanted = shallowReactive(new Map<symbol, string>());

/**
 * The previews under the key, read while a card wants them and forgotten once none does; no key reads nothing.
 */
export function useArtifactPreviews(key: () => string | null) {
    const page = usePage<ArtifactPreviewsPropsData>();
    const card = Symbol();
    const asked = shallowReactive(new Set<string>());
    const held = computed(() => page.props.artifactPreviews ?? {});

    keepWithTab(PREVIEWS);
    watch(key, want, { immediate: true });

    useTabReads([
        {
            name: PREVIEWS,
            shownKeys: () => [key()].filter((shown) => shown !== null),
            heldKeys: unwantedByOthers,
            wholeKeys: () => Object.keys(held.value),
        },
    ]);

    onBeforeUnmount(() => {
        wanted.delete(card);
        // Another card may take the key over while the page changes.
        void nextTick(() => dropFromTab(unwantedByOthers().map((unused) => `${PREVIEWS}.${unused}`)));
    });

    return computed((): ArtifactPreviewPageData | null | undefined => {
        const shown = key();

        return shown === null ? undefined : held.value[shown];
    });

    function want(shown: string | null): void {
        if (shown === null) {
            wanted.delete(card);

            return;
        }

        wanted.set(card, shown);
        asked.add(shown);
    }

    function unwantedByOthers(): string[] {
        const others = [...wanted].filter(([owner]) => owner !== card).map(([, shown]) => shown);

        return Object.keys(held.value).filter((kept) => asked.has(kept) && !others.includes(kept));
    }
}
