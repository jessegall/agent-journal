import { translate } from "@shared/translate";

// The one place times are written for the screen, in the viewer's language and time zone.

/**
 * A moment's date and time in the viewer's zone, such as 3 Nov 2026, 12:19, or with its seconds, 12:19:07.
 */
export function dateTime(at: string, seconds = false): string {
    const timeStyle = seconds ? "medium" : "short";

    return new Date(at).toLocaleString(undefined, { dateStyle: "medium", timeStyle });
}

/**
 * A moment's time of day in the reader's language, such as 12:19 or 12:19 PM; the language is the browser's unless one
 * is given.
 */
export function clockTime(at: string, language?: string): string {
    return new Date(at).toLocaleTimeString(language, { hour: "2-digit", minute: "2-digit" });
}

/**
 * How long something ran, in the largest unit that keeps it short: 850 ms, 2.1 s or 3 min 5 s.
 */
export function duration(milliseconds: number): string {
    if (milliseconds < 1000) {
        return `${milliseconds} ms`;
    }

    if (milliseconds < 60_000) {
        return `${(milliseconds / 1000).toFixed(1)} s`;
    }

    const seconds = Math.round(milliseconds / 1000);

    return translate("core.frontend.shared.format.minutes", {
        minutes: Math.floor(seconds / 60),
        seconds: seconds % 60,
    });
}
