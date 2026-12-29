import { usePage } from "@inertiajs/vue3";
import type { PendingVisit } from "@inertiajs/core";
import type { ChildCardData, PagePanelData } from "@generated/types/core";
import { cardInPanel } from "@shared/cardInPanel";
import { opensPage } from "@shared/childPage";
import { pathOf } from "@shared/pathOf";
import type { RouterHandlers, RouterMiddleware } from "./routerMiddleware";

/** The header that names the floating card open as a tab of the page. */
export const CARD_HEADER = "X-Journal-Card";

/**
 * Names the card open as a tab of the page on every request about that page, as the open dialog is named. The address
 * stays that of the page, so nothing of the card is left in it when the viewer goes elsewhere.
 */
export class OpenCardMiddleware implements RouterMiddleware {
    handlers(): RouterHandlers {
        return { before: ({ visit }) => this.nameCard(visit) };
    }

    private nameCard(visit: PendingVisit): void {
        const key = opensPage(visit) ? tabAt(visit.url.pathname) : openTabCard();

        if (key !== undefined) visit.headers = { ...visit.headers, [CARD_HEADER]: key };
    }
}

/**
 * The key of the card the page shown has open as a tab; none while a page of its own shows under that tab.
 */
export function openTabCard(): string | undefined {
    const panel = panelOfPage();

    return panel && cardInPanel(tabCards(), panel)?.key;
}

/** The key of the card that opens as a tab at the address. */
function tabAt(path: string): string | undefined {
    return tabCards().find(({ href }) => pathOf(href) === path)?.key;
}

function tabCards(): ChildCardData[] {
    const { cards = [] } = usePage<{ cards?: ChildCardData[] }>().props;

    return cards.filter(({ place }) => place === "tabs");
}

function panelOfPage(): PagePanelData | undefined {
    return usePage<{ panel?: PagePanelData }>().props.panel;
}
