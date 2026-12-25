import type { DashboardPointData } from "@generated/types/plugins";

/** The lowest and highest value a chart draws, with the round values that get a line. */
export type TrendScale = { lowest: number; highest: number; lines: number[] };

/** A day on the axis below a chart: how far from the left it stands, and which side of its words stands there. */
export type TrendDay = { day: string; position: number; align: "start" | "middle" | "end" };

const DAY_MILLISECONDS = 86_400_000;
const DAYS_OF_WEEK = 7;
const LINES_WANTED = 3;
const DAYS_BETWEEN_WANTED = 4;
const SPACE_AROUND = 0.08;
const EDGE = 14;

/** The scale the values fit in, with a little space above and below them. */
export function scaleOf(values: number[]): TrendScale {
    const least = Math.min(...values);
    const most = Math.max(...values);

    if (least === most) return { lowest: least - 1, highest: most + 1, lines: [least] };

    const space = (most - least) * SPACE_AROUND;
    const [lowest, highest] = [least - space, most + space];
    const step = roundStep((highest - lowest) / LINES_WANTED, values.every(Number.isInteger));
    const lines = [];

    for (let line = Math.ceil(lowest / step); line * step <= highest; line++) {
        lines.push(Number((line * step).toPrecision(12)));
    }

    return { lowest, highest, lines };
}

/** How far from the top a value stands, from 0 to 100. */
export function topOf(value: number, scale: TrendScale): number {
    return 100 - ((value - scale.lowest) / (scale.highest - scale.lowest)) * 100;
}

/** How far from the left each day stands, from 0 to 100, with the days between them that have no value. */
export function positionsOf(points: DashboardPointData[]): number[] {
    const days = points.map((point) => dayNumber(point.day));
    const length = Math.max(1, days[days.length - 1] - days[0]);

    return days.map((day) => ((day - days[0]) / length) * 100);
}

/** The first and the last day, and a few whole weeks from the first one between them. */
export function axisOf(points: DashboardPointData[]): TrendDay[] {
    const first = dayNumber(points[0].day);
    const length = dayNumber(points[points.length - 1].day) - first;
    const weeks = Math.max(1, Math.ceil(length / DAYS_BETWEEN_WANTED / DAYS_OF_WEEK));
    const between: TrendDay[] = [];

    for (let day = weeks * DAYS_OF_WEEK; day < length; day += weeks * DAYS_OF_WEEK) {
        const position = (day / length) * 100;

        if (position > EDGE && position < 100 - EDGE) {
            between.push({ day: dayAt(first + day), position, align: "middle" });
        }
    }

    return [
        { day: points[0].day, position: 0, align: "start" },
        ...between,
        { day: points[points.length - 1].day, position: 100, align: "end" },
    ];
}

/** A step of 1, 2 or 5 times a power of ten that is no smaller than wanted; whole for whole values. */
function roundStep(wanted: number, isWhole: boolean): number {
    const power = 10 ** Math.floor(Math.log10(wanted));
    const step = ([1, 2, 5].find((factor) => factor * power >= wanted) ?? 10) * power;

    return isWhole ? Math.max(1, step) : step;
}

function dayNumber(day: string): number {
    return Date.parse(`${day}T00:00:00Z`) / DAY_MILLISECONDS;
}

function dayAt(number: number): string {
    return new Date(number * DAY_MILLISECONDS).toISOString().slice(0, 10);
}
