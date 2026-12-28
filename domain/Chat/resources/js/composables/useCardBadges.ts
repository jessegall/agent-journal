import { usePage } from "@inertiajs/vue3";
import { computed, shallowRef, watch, type ComputedRef } from "vue";
import type { ChildCardBadgeData } from "@generated/types/core";
import { useViewerEvent } from "@shared/useViewerEvent";

const BADGE_SHOWN = ".CardBadgeShown";

type Badges = Record<string, ChildCardBadgeData>;
type BadgeShown = { inboxId: string; card: string; badge: ChildCardBadgeData };

/** What the buttons of the cards of a chat show, with each badge that came in a broadcast since in its place. */
export function useCardBadges(read: () => Badges): ComputedRef<Badges> {
    const page = usePage();
    const newer = shallowRef<Badges>({});

    watch(read, () => (newer.value = {}));

    useViewerEvent<BadgeShown>(BADGE_SHOWN, ({ inboxId, card, badge }) => {
        if (page.url.includes(inboxId)) newer.value = { ...newer.value, [card]: badge };
    });

    return computed(() => ({ ...read(), ...newer.value }));
}
