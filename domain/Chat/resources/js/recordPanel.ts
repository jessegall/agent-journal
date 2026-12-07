import type { IconStatus } from "@components/icon/IconStatusMark.vue";
import type { DockCardEnvelope, DockNode, StateLabelNode } from "@generated/types/chat";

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

/** Whether a card shows elements under its header; one past its budget, or with an empty root, shows none. */
export function hasContent(card: DockCardEnvelope): boolean {
    if (card.root === null) {
        return false;
    }

    return !("children" in card.root) || card.root.children.length > 0;
}

/** Elements that reach the card's edges, such as a terminal; every other element keeps its own padding. */
const FLUSH_PIECES: ReadonlySet<DockNode["type"]> = new Set(["console-output"]);

/** The elements a card shows under its header, one under another: its root stack's children, or the root alone. */
export function bodyElements(card: DockCardEnvelope): DockNode[] {
    if (card.root === null) {
        return [];
    }

    return card.root.type === "stack" ? card.root.children : [card.root];
}

/** Whether a element reaches the card's edges instead of keeping padding around it. */
export function isFlush(piece: DockNode): boolean {
    return FLUSH_PIECES.has(piece.type);
}

/** The key a record is known by across the chat's lines: its type and id. */
export function recordKey(card: DockCardEnvelope): string {
    return `${card.source.type}:${card.source.id}`;
}

/**
 * The record whose dialog is open: the newest card of the one the user clicked, so it follows its record as it changes.
 * Nothing opens by itself.
 */
export function openedRecordOf(cards: DockCardEnvelope[], selected: string | null): DockCardEnvelope | null {
    if (selected === null) {
        return null;
    }

    return cards.findLast((card) => recordKey(card) === selected) ?? null;
}
