import { router } from "@inertiajs/vue3";
import type { CardPlace, ChildCardData } from "@/generated/types/core";

/** What the page shows of the places of its cards: the cards themselves, and the panel that has some as its tabs. */
const PLACED = ["cards", "panel"];

/**
 * Opens a card at another place from now on, also on the viewer's other devices. A card that becomes a tab opens there at
 * once.
 */
export function moveCard(card: ChildCardData, place: CardPlace, onMoved: () => void = () => undefined): void {
    if (card.placeHref === undefined) return;

    router.post(
        card.placeHref,
        { place },
        {
            only: PLACED,
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                onMoved();

                if (place === "tabs") router.visit(card.href);
            },
        },
    );
}
