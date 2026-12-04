import type { IconStatus } from "@components/icon/IconStatusMark.vue";
import type { DockCardEnvelope, DockNode, StateLabelNode } from "@shared/dockCards";
import { isRunning } from "./composables/useChatTimeline";

/** The status mark on a card's icon: its state's own mark, or else what its tone says. */
export function iconStatusOf(state: StateLabelNode): IconStatus {
    if (state.mark !== null) {
        return state.mark;
    }

    return TONE_STATUS[state.tone];
}

const TONE_STATUS: Record<StateLabelNode["tone"], IconStatus> = {
    good: "done",
    danger: "failed",
    muted: "ended",
    neutral: "ended",
    note: "busy",
    warn: "busy",
};

/** Whether a card shows parts under its header; one past its budget, or with an empty root, shows none. */
export function hasContent(card: DockCardEnvelope): boolean {
    if (card.root === null) {
        return false;
    }

    return !("children" in card.root) || card.root.children.length > 0;
}

/** Parts that reach the card's edges, such as a terminal; every other part keeps its own padding. */
const FLUSH_PARTS: ReadonlySet<DockNode["type"]> = new Set(["console-output"]);

/** The parts a card shows under its header, one under another: its root stack's children, or the root alone. */
export function bodyParts(card: DockCardEnvelope): DockNode[] {
    if (card.root === null) {
        return [];
    }

    return card.root.type === "stack" ? card.root.children : [card.root];
}

/** Whether a part reaches the card's edges instead of keeping padding around it. */
export function isFlush(part: DockNode): boolean {
    return FLUSH_PARTS.has(part.type);
}

/** The key a record is known by across the chat's lines: its type and id. */
export function recordKey(card: DockCardEnvelope): string {
    return `${card.source.type}:${card.source.id}`;
}

/**
 * The record open beside the chat, from the newest card of each record the lines show: the one the user chose, else
 * the newest that still runs and that the user has not closed; none once that one ends.
 */
export function openedRecordOf(
    cards: DockCardEnvelope[],
    chosen: string | null,
    closed: string[],
): DockCardEnvelope | null {
    if (chosen !== null) {
        return cards.findLast((card) => recordKey(card) === chosen) ?? null;
    }

    const newest = new Map(cards.map((card) => [recordKey(card), card]));

    return [...newest.values()].findLast((card) => isCardRunning(card) && !closed.includes(recordKey(card))) ?? null;
}

/** Whether a card's record still runs: a time under its title or in its parts that has not finished. */
function isCardRunning(card: DockCardEnvelope): boolean {
    return card.header.details.some(isRunning) || isRunning(card.root);
}
