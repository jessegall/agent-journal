import type { Chart } from "@components/reading/chartText";
import { scaleBetween, scaleOf, zeroScaleOf, type ChartScale } from "@shared/chartScale";

/** One plot of a chart over places: the names it draws and the scale they are drawn on. */
export type ChartPlot = { series: number[]; scale: ChartScale };

const FROM_ZERO_BELOW = 1 / 3;
const SHARE_OF_PLOT = 0.82;

/** The plots of lines or columns: one for all names, or one for each, all equally steep. */
export function plotsOf({ type, isApart, names, places }: Chart): ChartPlot[] {
    const all = names.map((_, series) => series);
    const groups = isApart ? all.map((series) => [series]) : [all];
    const values = groups.map((group) =>
        places.flatMap((place) => group.flatMap((series) => place.cells[series].value ?? [])),
    );
    const isFitted = values.map((numbers) => type === "lines" && fits(numbers));
    const steepness = Math.max(0, ...values.map((numbers, at) => (isFitted[at] ? spreadOf(numbers) : 0)));

    return groups.map((series, at) => {
        const numbers = values[at];

        if (!isFitted[at]) return { series, scale: zeroScaleOf(numbers) };

        return { series, scale: isApart ? equalScaleOf(numbers, steepness) : scaleOf(numbers) };
    });
}

/** Whether a scale leaves zero out, so its bottom edge is wavy. */
export function isTorn({ lowest, highest }: ChartScale): boolean {
    return lowest > 0 || highest < 0;
}

/** Lines start at zero when their lowest number is under a third of their highest. */
function fits(numbers: number[]): boolean {
    const least = Math.min(...numbers);
    const most = Math.max(...numbers);

    return numbers.length > 0 && (least < 0 || least >= most * FROM_ZERO_BELOW) && most !== 0;
}

/** How far the numbers lie apart beside the middle of them. */
function spreadOf(numbers: number[]): number {
    const least = Math.min(...numbers);
    const most = Math.max(...numbers);

    return least + most === 0 ? 0 : (most - least) / Math.abs((most + least) / 2);
}

function equalScaleOf(numbers: number[], steepness: number): ChartScale {
    const middle = (Math.min(...numbers) + Math.max(...numbers)) / 2;
    const half = (steepness * Math.abs(middle)) / SHARE_OF_PLOT / 2;

    if (half === 0) return scaleOf(numbers);

    return scaleBetween(middle - half, middle + half, numbers.every(Number.isInteger));
}
