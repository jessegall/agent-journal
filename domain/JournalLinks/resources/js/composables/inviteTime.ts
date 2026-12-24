import { calendarDaysBetween, clockTime, dateTime } from "@shared/format";
import { translate } from "@shared/translate";

/** Until when an invite works, in the viewer's zone: Until today 17:30, Until tomorrow 09:15, or its date. */
export function untilTime(at: string, now: Date): string {
    const daysAhead = calendarDaysBetween(now, new Date(at));
    const time = clockTime(at);

    if (daysAhead === 0) return translate("journal-links.frontend.until.today", { time });
    if (daysAhead === 1) return translate("journal-links.frontend.until.tomorrow", { time });

    return translate("journal-links.frontend.until.later", { time: dateTime(at) });
}
