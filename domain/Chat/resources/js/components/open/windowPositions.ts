import type { WindowPosition } from "@components/layout/FloatingWindow.vue";

const SIZE = { width: 400, height: 520 };

/** The space between a window and the edge of the screen, and between two windows. */
const EDGE = 16;

/** How far a window stands from the one it covers when no place is free. */
const STEP = 24;

/** The space between the minimised chats and a window beside them. */
const TAB_GAP = 8;

/** The height of a minimised chat with a new message. */
const TAB_HEIGHT = 52;

/** The width of a minimised chat. */
const TAB_WIDTH = 236;

/**
 * Where a window opens: at the lower right of the screen, or beside the ones that stand there.
 */
export function freePosition(others: readonly WindowPosition[]): WindowPosition {
    const top = Math.max(EDGE, window.innerHeight - SIZE.height - EDGE);
    const first = { ...SIZE, left: Math.max(0, window.innerWidth - SIZE.width - EDGE), top };

    for (let left = first.left; left >= EDGE; left -= SIZE.width + EDGE) {
        const position = { ...first, left };

        if (!others.some((other) => overlap(position, other))) return position;
    }

    return { ...first, left: first.left - others.length * STEP, top: Math.max(0, top - others.length * STEP) };
}

/**
 * How far from the right of the screen the minimised chats stand, so no window covers them; at the edge when there is no
 * free place for them.
 */
export function rightOfTabs(count: number, windows: readonly WindowPosition[]): number {
    const width = count * TAB_WIDTH + (count - 1) * TAB_GAP;
    const top = window.innerHeight - TAB_HEIGHT;
    const reaching = windows.filter((position) => position.top + position.height > top);
    let right = EDGE;

    for (const position of reaching.toSorted((one, other) => endOf(other) - endOf(one))) {
        const left = window.innerWidth - right - width;
        const covers = position.left < left + width + TAB_GAP && endOf(position) > left - TAB_GAP;

        if (covers) right = window.innerWidth - position.left + TAB_GAP;
    }

    return right + width > window.innerWidth ? EDGE : right;
}

function endOf(position: WindowPosition): number {
    return position.left + position.width;
}

function overlap(one: WindowPosition, other: WindowPosition): boolean {
    const isBeside = endOf(one) <= other.left || endOf(other) <= one.left;
    const isAbove = one.top + one.height <= other.top || other.top + other.height <= one.top;

    return !isBeside && !isAbove;
}
