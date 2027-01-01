import { router, usePage } from "@inertiajs/vue3";
import { onMounted, onUnmounted, ref, watch } from "vue";
import type { CardPlace, ChildCardData } from "@/generated/types/core";
import { visitAutomatically } from "@shared/automaticRequests";
import { opensPage } from "@shared/childPage";
import { keepOpenTab, takeOpenTab } from "@shared/openTabs";
import { pathOf } from "@shared/pathOf";
import { useCardWindows } from "@shared/useCardWindows";
import { PHONE_WIDTH, useMediaMatch } from "@shared/useMediaMatch";

/** Which cards of a page are open over it, and where each opens on this screen. */
type OpenCards = {
    isOpen: (card: ChildCardData) => boolean;
    setOpen: (card: ChildCardData, isNowOpen: boolean) => void;
    opensAt: (card: ChildCardData) => CardPlace;
};

/**
 * Which floating cards of a page are open: one at a time under its button, and any that the viewer made a window. A visit
 * to the address of a card opens it at once, over the page as it stands, and closes a panel that is open beside the page
 * first; any other visit closes the one under its button. The address of a card that is a tab opens the panel, as that of
 * any other tab. A card that the viewer moves in another window of the browser stays open here, at its new place.
 */
export function useChildCards(cards: () => ChildCardData[], pageHref: () => string): OpenCards {
    const page = usePage<{ cards?: ChildCardData[] }>();
    const openKey = ref<string | null>(null);
    const windows = useCardWindows();
    const isPhone = useMediaMatch(PHONE_WIDTH);

    const stopListening = router.on("before", (event) => {
        const { visit } = event.detail;

        if (!opensPage(visit) || visit.prefetch || visit.async) return;

        if (visit.url.pathname !== pathOf(pageHref())) keepOpenTab(pageHref(), undefined);

        const card = cards().find(({ href }) => pathOf(href) === visit.url.pathname);

        if (card === undefined) {
            openKey.value = null;

            return;
        }

        if (opensAt(card) === "tabs") return;

        event.preventDefault();
        openOverPage(card);
    });

    watch(
        () => cards().find((card) => card.opensWithPage && opensAt(card) !== "tabs")?.key,
        (key) => openNamed(cards().find((card) => card.key === key)),
        { immediate: true },
    );

    watch(openKey, (key) => key === null && leaveCardAddress());

    watch(openTab, (card) => {
        keepOpenTab(pageHref(), card?.key);

        if (card !== undefined) leaveCardAddress();
    });

    watch(() => new Map(cards().map(({ key, place }) => [key, place])), keepMovedOpen);

    onMounted(openTabAgain);

    onUnmounted(stopListening);

    /** The card the page has open as a tab. */
    function openTab(): ChildCardData | undefined {
        const { openKey: tabKey } = (page.props.panel ?? {}) as { openKey?: string };

        return cards().find((card) => card.key === tabKey && opensAt(card) === "tabs");
    }

    /** Opens the tab the viewer had open before the browser read the page anew, as the address does not name it. */
    function openTabAgain(): void {
        const shown = openTab();

        if (shown !== undefined) {
            keepOpenTab(pageHref(), shown.key);
            leaveCardAddress();

            return;
        }

        const kept = takeOpenTab(pageHref());
        const card = cards().find(({ key }) => key === kept);

        if (card && opensAt(card) === "tabs") visitAutomatically(card.href, { replace: true, preserveState: true });
    }

    /** Where the card opens: a phone has no room for a window. */
    function opensAt(card: ChildCardData): CardPlace {
        return card.place === "window" && isPhone.value ? "button" : card.place;
    }

    function isOpen(card: ChildCardData): boolean {
        return opensAt(card) === "window" ? windows.isOpen(card.key) : openKey.value === card.key;
    }

    function setOpen(card: ChildCardData, isNowOpen: boolean): void {
        if (opensAt(card) === "window") windows.setOpen(card.key, isNowOpen);
        else if (isNowOpen) openKey.value = card.key;
        else if (openKey.value === card.key) openKey.value = null;
    }

    /** On a phone every card opens under its button, wherever it stands on another screen. */
    function keepMovedOpen(_places: Map<string, CardPlace>, earlier: Map<string, CardPlace>): void {
        if (isPhone.value) return;

        cards().forEach((card) => {
            const isMovedFromButton = card.place === "window" && earlier.get(card.key) === "button";
            const isMovedFromWindow = card.place === "button" && earlier.get(card.key) === "window";

            if (isMovedFromButton && openKey.value === card.key) {
                openKey.value = null;
                windows.setOpen(card.key, true);
            }

            if (isMovedFromWindow && windows.isOpen(card.key)) {
                windows.setOpen(card.key, false);
                openKey.value = card.key;
            }
        });
    }

    /** Opens the card the address names. A window leaves the address at once, as it stays open without it. */
    function openNamed(card: ChildCardData | undefined): void {
        if (card === undefined) return;

        setOpen(card, true);

        if (opensAt(card) === "window") leaveCardAddress();
    }

    function openOverPage(card: ChildCardData): void {
        if (pathOf(page.url) === pathOf(pageHref())) {
            setOpen(card, true);

            return;
        }

        router.visit(pageHref(), {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => setOpen(card, true),
        });
    }

    /** Takes the card out of the address that opened it, so reading the page anew leaves it closed. */
    function leaveCardAddress(): void {
        if (!cards().some((card) => card.opensWithPage) || pathOf(page.url) !== pathOf(pageHref())) return;

        const url = pathOf(page.url);
        if (url === page.url) return;

        router.replace({
            url,
            props: (previous) => ({
                ...previous,
                cards: cards().map((card) => ({ ...card, opensWithPage: false })),
            }),
            preserveScroll: true,
            preserveState: true,
        });
    }

    return { isOpen, setOpen, opensAt };
}
