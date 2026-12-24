import type { DashboardColumnData, DashboardValueType } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText } from "./findingNumbers";

/** One value of a table, a number or a fact, as the plugin gave it. */
export type DashboardValue = string | number | null | undefined;

const COMPACT_FROM = 1_000_000;

const dayFormat = new Intl.DateTimeFormat("en-GB", { day: "numeric", month: "short", timeZone: "UTC" });
const dayWithYearFormat = new Intl.DateTimeFormat("en-GB", {
    day: "numeric",
    month: "short",
    year: "numeric",
    timeZone: "UTC",
});
const compactFormat = new Intl.NumberFormat("en-US", { notation: "compact", maximumFractionDigits: 1 });

/** A day given as year-month-day, such as 23 Dec, with its year only when that is not the year of now. */
export function dayText(day: string, now = new Date()): string {
    const date = new Date(`${day}T00:00:00Z`);
    const format = date.getUTCFullYear() === now.getFullYear() ? dayFormat : dayWithYearFormat;

    return format.format(date);
}

/** A large number on its own: with its thousands apart, and from a million on in short, such as 1.2M. */
export function largeNumberText(value: number): string {
    return Math.abs(value) >= COMPACT_FROM ? compactFormat.format(value) : numberText(value);
}

/** A value by its type; a dash for one that is not there. */
export function valueText(value: DashboardValue, type: DashboardValueType): string {
    if (value === null || value === undefined || value === "") return translate("plugins.frontend.dashboard.no_value");
    if (typeof value === "number") return numberText(value);

    return type === "date" ? dayText(value) : value;
}

/** Whether the first of two entries of a table goes before the second, by one column; empty values go last. */
export function compareBy(column: DashboardColumnData, isDescending: boolean) {
    return (first: Record<string, DashboardValue>, second: Record<string, DashboardValue>): number => {
        const [one, two] = [first[column.key], second[column.key]];

        if (isEmpty(one) || isEmpty(two)) return Number(isEmpty(one)) - Number(isEmpty(two));

        const order =
            typeof one === "number" && typeof two === "number"
                ? one - two
                : String(one).localeCompare(String(two), "en", { numeric: true });

        return isDescending ? -order : order;
    };
}

function isEmpty(value: DashboardValue): boolean {
    return value === null || value === undefined || value === "";
}
