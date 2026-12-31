/** The lowest and highest value a chart draws, with the round values that get a line. */
export type ChartScale = { lowest: number; highest: number; lines: number[] };

/** A place of a line in a plot, from 0 to 100 across and down; a place without a number has no height. */
export type LinePlace = { x: number; y: number | null };

const LINES_WANTED = 3;
const LINES_WANTED_FROM_ZERO = 4;
const SPACE_AROUND = 0.08;

/** The scale the values fit in, with a little space above and below them. */
export function scaleOf(values: number[]): ChartScale {
    const least = Math.min(...values);
    const most = Math.max(...values);

    if (least === most) return { lowest: least - 1, highest: most + 1, lines: [least] };

    const space = (most - least) * SPACE_AROUND;

    return scaleBetween(least - space, most + space, values.every(Number.isInteger));
}

/** The scale between two ends, with lines at the round values inside them. */
export function scaleBetween(lowest: number, highest: number, isWhole: boolean): ChartScale {
    const step = roundStep((highest - lowest) / LINES_WANTED, [1, 2, 5], isWhole);
    const lines = [];

    for (let line = Math.ceil(lowest / step); line * step <= highest; line++) lines.push(tidy(line * step));

    return { lowest, highest, lines };
}

/** The scale from zero up to the first round line at or above the highest value. */
export function zeroScaleOf(values: number[]): ChartScale {
    const most = Math.max(0, ...values) || 1;
    const step = roundStep(most / LINES_WANTED_FROM_ZERO, [1, 2, 2.5, 5], values.every(Number.isInteger));
    const count = Math.ceil(tidy(most / step));
    const lines = Array.from({ length: count + 1 }, (_, line) => tidy(line * step));

    return { lowest: 0, highest: lines[count], lines };
}

/** How far from the top a value stands, from 0 to 100. */
export function topOf(value: number, scale: ChartScale): number {
    return 100 - ((value - scale.lowest) / (scale.highest - scale.lowest)) * 100;
}

/** The path of a line through the places, broken where a number is missing. */
export function linePath(places: LinePlace[]): string {
    let isDown = false;

    return places.reduce((path, { x, y }) => {
        if (y === null) {
            isDown = false;

            return path;
        }

        const move = isDown ? "L" : "M";

        isDown = true;

        return `${path}${move}${x.toFixed(2)} ${y.toFixed(2)}`;
    }, "");
}

/** How wide the bar of a count is beside the longest one, in percents. */
export function barWidth(count: number, longest: number): string {
    return `${longest === 0 ? 0 : (count / longest) * 100}%`;
}

/** A step of one of the factors times a power of ten that is no smaller than wanted; whole for whole values. */
function roundStep(wanted: number, factors: number[], isWhole: boolean): number {
    const power = 10 ** Math.floor(Math.log10(wanted));
    const steps = [...factors, 10].map((factor) => tidy(factor * power));
    const step = steps.find((one) => one >= wanted && (!isWhole || Number.isInteger(one)));

    return step ?? (isWhole ? Math.max(1, Math.ceil(wanted)) : steps[steps.length - 1]);
}

function tidy(value: number): number {
    return Number(value.toPrecision(12));
}
