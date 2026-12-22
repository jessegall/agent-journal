/** The most parts the bar of a check's coverage is drawn in. */
export const PARTS_LIMIT = 24;

/**
 * The parts of the bar that shows how many rules were checked: true for a checked part, false for a missed one. A check
 * of many rules gets fewer, larger parts, and as long as one rule was missed at least one part says so.
 */
export function coverageParts(checked: number, missed: number): boolean[] {
    const total = checked + missed;
    const count = Math.min(total, PARTS_LIMIT);
    const share = total === 0 ? 0 : Math.ceil((missed / total) * count);
    const missedParts = checked === 0 ? count : Math.min(share, count - 1);

    return Array.from({ length: count }, (_, position) => position < count - missedParts);
}
