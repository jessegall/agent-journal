// Draws the values of a measure as a line in a box of 100 by 100, with a gap where there is no value.

/** A value for each step of the line, the newest last; null where nothing was measured. */
export type LineValues = (number | null)[];

type LinePoint = { x: number; y: number; value: number };

/** The path through every value; a value above the top runs along it. */
export function linePath(values: LineValues, top: number): string {
    return rangesOf(values, top)
        .map((range) => range.map((point, index) => `${index === 0 ? "M" : "L"}${at(point)}`).join(""))
        .join("");
}

/** The path through what lies above the threshold only. */
export function pathAbove(values: LineValues, top: number, threshold: number): string {
    return rangesOf(values, top)
        .map((range) =>
            range
                .slice(1)
                .map((end, index) => stepAbove(range[index], end, threshold))
                .join(""),
        )
        .join("");
}

/** The height of a value in the box: 0 at the top and 100 at the bottom. */
export function heightOf(value: number, top: number): number {
    return 100 - (Math.min(value, top) / top) * 100;
}

function stepAbove(start: LinePoint, end: LinePoint, threshold: number): string {
    if (start.value <= threshold && end.value <= threshold) return "";

    const first = start.value > threshold ? start : crossing(start, end, threshold);
    const last = end.value > threshold ? end : crossing(start, end, threshold);

    return `M${at(first)}L${at(last)}`;
}

function crossing(start: LinePoint, end: LinePoint, threshold: number): LinePoint {
    const share = (threshold - start.value) / (end.value - start.value);

    return {
        x: start.x + (end.x - start.x) * share,
        y: start.y + (end.y - start.y) * share,
        value: threshold,
    };
}

function rangesOf(values: LineValues, top: number): LinePoint[][] {
    const ranges: LinePoint[][] = [[]];

    values.forEach((value, index) => {
        if (value === null) {
            ranges.push([]);

            return;
        }

        const x = (index / Math.max(1, values.length - 1)) * 100;

        ranges.at(-1)?.push({ x, y: heightOf(value, top), value: Math.min(value, top) });
    });

    return ranges.filter((range) => range.length > 0);
}

function at(point: LinePoint): string {
    return `${point.x.toFixed(2)} ${point.y.toFixed(2)}`;
}
