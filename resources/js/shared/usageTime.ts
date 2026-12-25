import { SCREEN_LANGUAGE } from "@shared/format";
import { translate } from "@shared/translate";

const MINUTE = 60_000;

const HOUR = 60 * MINUTE;

const DAY = 24 * HOUR;

/** A span in its largest whole unit: 40 min or 5 h. */
export function spanWords(milliseconds: number): string {
    if (milliseconds < HOUR) {
        const minutes = Math.max(1, Math.round(milliseconds / MINUTE));

        return translate("core.frontend.shared.format.minutes_short", { minutes });
    }

    return translate("core.frontend.shared.format.hours_short", { hours: Math.round(milliseconds / HOUR) });
}

/**
 * When something starts again, in the viewer's time: resets in 2 h within a day, resets Monday within the week, else
 * resets 27 December.
 */
export function resetWords(at: string, now: Date): string {
    const date = new Date(at);
    const span = date.getTime() - now.getTime();

    if (span < DAY) return translate("core.frontend.usage.resets_in", { time: spanWords(Math.max(span, 0)) });

    const options: Intl.DateTimeFormatOptions =
        span < 7 * DAY ? { weekday: "long" } : { day: "numeric", month: "long" };

    return translate("core.frontend.usage.resets_on", { day: date.toLocaleDateString(SCREEN_LANGUAGE, options) });
}

/** Whether the moment is over an hour ago. */
export function isLongAgo(at: Date, now: Date): boolean {
    return now.getTime() - at.getTime() > HOUR;
}
