import type { ChildCardData, PagePanelData } from "@generated/types/core";

/**
 * The card that stands open as a tab of the panel; none while the panel shows a page of its own under that tab, such as one
 * of the agents a card lists.
 */
export function cardInPanel(cards: ChildCardData[], panel: PagePanelData): ChildCardData | undefined {
    return cards.find(
        ({ key, place, component }) =>
            place === "tabs" &&
            key === panel.openKey &&
            component.owner === panel.component?.owner &&
            component.path === panel.component?.path,
    );
}
