// The one place times are written for the screen, in the viewer's language and time zone.

/**
 * A moment's date and time in the viewer's zone, such as 3 Nov 2026, 12:19.
 */
export function dateTime(at: string): string {
    return new Date(at).toLocaleString(undefined, { dateStyle: "medium", timeStyle: "short" });
}
