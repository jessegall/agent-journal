import { nextTick } from "vue";
import { prefersReducedMotion } from "@shared/reducedMotion";
import type { DockItemData } from "@generated/types/chat";

const LINES = "[data-record-card-toggle], [data-done-cards-toggle]";

/** Whether the record of the card waits for the viewer. */
export function waitsForViewer(item: DockItemData): boolean {
    return item.card.value?.tone === "waiting";
}

/** Whether the cards that came or went between the two all moved from their place in the chat or to it. */
export function haveMoved(now: readonly DockItemData[], before: readonly DockItemData[]): boolean {
    const [keys, earlierKeys] = [now, before].map((items) => new Set(items.map(({ key }) => key)));
    const came = now.filter(({ key }) => !earlierKeys.has(key));
    const went = before.filter(({ key }) => !keys.has(key));

    return [...came, ...went].every(({ place }) => place !== undefined);
}

/**
 * Hands the focus on from a part of the dock that goes: to the line that takes its place, else to the one before it. Tells
 * whether there was one to take it, which is so too when the part did not hold the focus.
 */
export async function moveFocusFrom(leaving: Element, list: Element | null): Promise<boolean> {
    if (!leaving.contains(document.activeElement)) return true;

    await nextTick();

    const lines = [...(list?.querySelectorAll<HTMLElement>(LINES) ?? [])].filter((line) => isStaying(line, leaving));
    const next = lines.find((line) => isAfter(line, leaving)) ?? lines.at(-1);

    next?.focus();

    return next !== undefined;
}

/** Scrolls the list so that the card shows, once the card has its height. */
export async function revealCard(card: Element, list: HTMLElement): Promise<void> {
    await nextTick();
    await Promise.allSettled(runningTransitions(card).map(({ finished }) => finished));

    const shown = list.getBoundingClientRect();
    const box = card.getBoundingClientRect();
    const above = box.top - shown.top;
    const below = box.bottom - shown.bottom;
    const distance = below > 0 ? Math.min(above, below) : Math.min(above, 0);

    if (Math.abs(distance) < 1) return;

    list.scrollBy({ top: distance, behavior: prefersReducedMotion() ? "instant" : "smooth" });
}

function runningTransitions(card: Element): Animation[] {
    return card.getAnimations?.({ subtree: true }).filter((animation) => "transitionProperty" in animation) ?? [];
}

function isStaying(line: HTMLElement, leaving: Element): boolean {
    return (
        !leaving.contains(line) && line.closest(".dock-fold-leave-active, .dock-rise-leave-active, [inert]") === null
    );
}

function isAfter(line: HTMLElement, leaving: Element): boolean {
    return Boolean(leaving.compareDocumentPosition(line) & Node.DOCUMENT_POSITION_FOLLOWING);
}
