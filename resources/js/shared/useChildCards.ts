import { router, usePage } from "@inertiajs/vue3";
import { onUnmounted, ref, watch, type Ref } from "vue";
import type { ChildCardData } from "@/generated/types/core";
import { opensPage } from "@shared/childPage";

/**
 * Which floating card of a page is open: one at a time, by its key. A visit to the address of a card opens it at once, over
 * the page as it stands, and closes a panel that is open beside the page first; any other visit closes the card.
 */
export function useChildCards(cards: () => ChildCardData[], pageHref: () => string): { openKey: Ref<string | null> } {
    const page = usePage();
    const openKey = ref<string | null>(null);

    const stopListening = router.on("before", (event) => {
        const { visit } = event.detail;

        if (!opensPage(visit) || visit.prefetch || visit.async) return;

        const card = cards().find(({ href }) => pathOf(href) === visit.url.pathname);

        if (card === undefined) {
            openKey.value = null;

            return;
        }

        event.preventDefault();
        openOverPage(card.key);
    });

    watch(
        () => cards().find((card) => card.opensWithPage)?.key,
        (key) => key !== undefined && (openKey.value = key),
        { immediate: true },
    );

    watch(openKey, (key) => key === null && leaveCardAddress());

    onUnmounted(stopListening);

    function openOverPage(key: string): void {
        if (pathOf(page.url) === pathOf(pageHref())) {
            openKey.value = key;

            return;
        }

        router.visit(pageHref(), { onFinish: () => (openKey.value = key) });
    }

    /** Takes the card out of the address that opened it, so reading the page anew leaves it closed. */
    function leaveCardAddress(): void {
        if (pathOf(page.url) === page.url || pathOf(page.url) !== pathOf(pageHref())) return;

        router.replace({ url: pathOf(page.url), preserveScroll: true, preserveState: true });
    }

    return { openKey };
}

function pathOf(href: string): string {
    return new URL(href, window.location.origin).pathname;
}
