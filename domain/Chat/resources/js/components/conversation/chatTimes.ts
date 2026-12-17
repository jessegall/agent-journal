import { calendarDaysBetween, clockTime, dayTime } from "@shared/format";

const HOUR = 3_600_000;

/**
 * The quiet line of time before an entry: its day and time before the first entry or on another day than the entry
 * before it, its time of day an hour or more after it on the same day, and none otherwise.
 */
export function timeLineOf(at: string, previousAt: string | undefined, now: Date): string | null {
    if (previousAt === undefined) return dayTime(at, now);

    const moment = new Date(at);
    const previous = new Date(previousAt);

    if (calendarDaysBetween(previous, moment) > 0) return dayTime(at, now);

    const pause = moment.getTime() - previous.getTime();

    return pause >= HOUR ? clockTime(at) : null;
}
