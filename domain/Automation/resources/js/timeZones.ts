import { SCREEN_LANGUAGE } from "@shared/format";

/** The time zone of the viewer's own clock. */
export function viewerZone(): string {
    return Intl.DateTimeFormat().resolvedOptions().timeZone;
}

/**
 * Every time zone the browser knows by its city, with the part of the world as its note, the chosen one and the viewer's
 * own first.
 */
export function zoneChoices(chosen: string): { value: string; label: string; note: string }[] {
    const zones = new Set([chosen, viewerZone(), "UTC", ...Intl.supportedValuesOf("timeZone")]);

    return [...zones].map((zone) => {
        const names = zone.replaceAll("_", " ").split("/");

        return { value: zone, label: names.pop() ?? zone, note: names.join(" · ") };
    });
}

/** The day it is now in the zone, such as 2026-12-24. */
export function today(zone: string): string {
    return new Intl.DateTimeFormat("en-CA", { timeZone: zone, dateStyle: "short" }).format(new Date());
}

/** The name of a day of the week, where 1 is Monday. */
export function weekdayName(day: number, length: "short" | "long"): string {
    return new Intl.DateTimeFormat(SCREEN_LANGUAGE, { weekday: length, timeZone: "UTC" }).format(
        Date.UTC(2024, 0, day),
    );
}
