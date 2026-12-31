import type { DashboardPointData } from "@generated/types/plugins";

/** A day on the axis below a chart: how far from the left it stands, and which side of its words stands there. */
export type TrendDay = { day: string; position: number; align: "start" | "middle" | "end" };

const DAY_MILLISECONDS = 86_400_000;
const DAYS_OF_WEEK = 7;
const DAYS_BETWEEN_WANTED = 4;
const EDGE = 14;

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

function dayNumber(day: string): number {
    return Date.parse(`${day}T00:00:00Z`) / DAY_MILLISECONDS;
}

function dayAt(number: number): string {
    return new Date(number * DAY_MILLISECONDS).toISOString().slice(0, 10);
}
