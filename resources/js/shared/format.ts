import { translate } from "@shared/translate";

const DAY = 86_400_000;

const WEEKDAY_SPAN = 6;

/**
 * The language times and dates are written in on every screen: that of its other words, with the day first and a clock
 * of 24 hours, as the server writes them. The time zone stays that of the viewer.
 */
export const SCREEN_LANGUAGE = "en-GB";

/**
 * A moment's date and time in the viewer's zone, such as 3 Nov 2026, 12:19, or with its seconds, 12:19:07.
 */
export function dateTime(at: string, seconds = false): string {
    const timeStyle = seconds ? "medium" : "short";

    return new Date(at).toLocaleString(SCREEN_LANGUAGE, { dateStyle: "medium", timeStyle });
}

/**
 * A moment's date and time in the viewer's zone with its offset, such as 3 Nov 2026, 12:19 GMT+01:00.
 */
export function dateTimeWithOffset(at: string): string {
    return new Date(at).toLocaleString(SCREEN_LANGUAGE, {
        day: "numeric",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
        timeZoneName: "longOffset",
    });
}

/**
 * A moment's day and month in the viewer's zone, such as 14 Jan.
 */
export function date(at: string): string {
    return new Date(at).toLocaleDateString(SCREEN_LANGUAGE, { day: "numeric", month: "short" });
}

/**
 * A moment's time of day in the viewer's zone, such as 09:05 or 15:19.
 */
export function clockTime(at: string): string {
    return new Date(at).toLocaleTimeString(SCREEN_LANGUAGE, { hour: "2-digit", minute: "2-digit" });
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

/**
 * How long something ran in whole seconds, so a counting time never flickers: 41 s or 3 min 5 s. A start that lies ahead,
 * as the clock of the server runs before that of the viewer, counts as 0 s.
 */
export function runTime(milliseconds: number, showSecondsWithMinutes = true): string {
    const seconds = Math.max(0, Math.floor(milliseconds / 1000));

    if (seconds < 60) {
        return `${seconds} s`;
    }

    const minutes = Math.floor(seconds / 60);
    if (!showSecondsWithMinutes) return translate("core.frontend.shared.format.minutes_short", { minutes });

    return translate("core.frontend.shared.format.minutes", {
        minutes,
        seconds: seconds % 60,
    });
}

/**
 * How long something lasts in minutes and hours: 42 min, 2 h or 1 h 30 min; at least a minute.
 */
export function span(since: string, until: string | Date): string {
    const end = until instanceof Date ? until.getTime() : Date.parse(until);
    const total = Math.max(1, Math.floor((end - Date.parse(since)) / 60_000));
    const hours = Math.floor(total / 60);
    const minutes = total % 60;
    const minuteWords = translate("core.frontend.shared.format.minutes_short", { minutes });

    if (hours === 0) return minuteWords;

    const hourWords = translate("core.frontend.shared.format.hours_short", { hours });

    return minutes === 0 ? hourWords : `${hourWords} ${minuteWords}`;
}

/**
 * A moment's day and time in the viewer's zone: Today 09:12, Yesterday 17:48, Mon 22:31 within six days, 12 Dec 22:31,
 * or 12 Dec 2025 22:31 in another year.
 */
export function dayTime(at: string, now: Date): string {
    const date = new Date(at);
    const time = clockTime(at);
    const daysBack = calendarDaysBetween(date, now);

    if (daysBack === 0) return translate("core.frontend.shared.format.today", { time });
    if (daysBack === 1) return translate("core.frontend.shared.format.yesterday", { time });
    if (Math.abs(daysBack) <= WEEKDAY_SPAN) return `${weekdayOf(date)} ${time}`;

    return `${dateOf(date, now)} ${time}`;
}

/**
 * A moment before or after now in full, in the viewer's zone: Today 08:45, Yesterday 08:45, or Tue 22 Dec 08:45, with its
 * year only when that is not the year of now.
 */
export function fullDayTime(at: string, now: Date): string {
    const date = new Date(at);
    const daysBack = calendarDaysBetween(date, now);

    if (daysBack === 0 || daysBack === 1) return dayTime(at, now);

    return `${weekdayOf(date)} ${dateOf(date, now)} ${clockTime(at)}`;
}

/**
 * A moment before or after now as short as it can be, in the viewer's zone: 08:45 today, Fri 08:45 within the week, or
 * 1 Jan 09:00.
 */
export function shortMoment(at: string, now: Date): string {
    const date = new Date(at);
    const time = clockTime(at);
    const days = Math.abs(calendarDaysBetween(date, now));

    if (days === 0) return time;
    if (days <= WEEKDAY_SPAN) return `${weekdayOf(date)} ${time}`;

    return `${date.toLocaleDateString(SCREEN_LANGUAGE, { day: "numeric", month: "short" })} ${time}`;
}

/**
 * The day of a moment in the viewer's zone: Today, Yesterday, or its date.
 */
export function dayName(at: string, now: Date): string {
    const date = new Date(at);
    const daysBack = calendarDaysBetween(date, now);

    if (daysBack === 0) return translate("core.frontend.shared.format.this_day");
    if (daysBack === 1) return translate("core.frontend.shared.format.day_before");

    return dateOf(date, now);
}

/**
 * The time a message shows in its controls and its name: its time of day when it was written today, else its day and
 * time.
 */
export function messageTime(at: string, now: Date): string {
    const isToday = calendarDaysBetween(new Date(at), now) === 0;

    return isToday ? clockTime(at) : dayTime(at, now);
}

/** When something changed, as a list shows it: its time of day when that was today, else its date. */
export function timeOrDate(at: string, now: Date): string {
    const date = new Date(at);

    return calendarDaysBetween(date, now) === 0 ? clockTime(at) : dateOf(date, now);
}

/** How long ago a moment was: "Just now", "2 min ago" or "1 hour ago"; from a day on, its day and time. */
export function timeAgo(at: string, now: Date): string {
    const minutes = Math.floor((now.getTime() - Date.parse(at)) / 60_000);
    const hours = Math.floor(minutes / 60);

    if (minutes < 1) return translate("core.frontend.shared.format.just_now");
    if (hours < 1) return translate("core.frontend.shared.format.minutes_ago", { minutes });
    if (hours === 1) return translate("core.frontend.shared.format.hour_ago");
    if (hours < 24) return translate("core.frontend.shared.format.hours_ago", { hours });

    return dayTime(at, now);
}

/** The days from the first to the last, such as 1 – 30 Nov or one day as 30 Nov, with their years when they help. */
export function dateRange(first: Date, last: Date, now: Date): string {
    const isOneMonth = first.getMonth() === last.getMonth() && first.getFullYear() === last.getFullYear();

    if (isOneMonth && first.getDate() === last.getDate()) return dateOf(last, now);
    if (isOneMonth) return `${first.getDate()} – ${dateOf(last, now)}`;

    const from = first.getFullYear() === last.getFullYear() ? now : new Date(0);

    return `${dateOf(first, from)} – ${dateOf(last, from)}`;
}

/** How many days of the viewer's calendar lie from the first date to the last one. */
export function calendarDaysBetween(first: Date, last: Date): number {
    const start = new Date(first.getFullYear(), first.getMonth(), first.getDate());
    const end = new Date(last.getFullYear(), last.getMonth(), last.getDate());
    const span = end.getTime() - start.getTime();

    return Math.round(span / DAY);
}

/** The short name of the moment's day of the week, such as Mon. */
function weekdayOf(date: Date): string {
    return date.toLocaleDateString(SCREEN_LANGUAGE, { weekday: "short" });
}

/** The moment's day and month, such as 12 Dec, with its year only when that is not the year of now. */
export function dateOf(date: Date, now: Date): string {
    const isCurrentYear = date.getFullYear() === now.getFullYear();
    const options: Intl.DateTimeFormatOptions = isCurrentYear
        ? { day: "numeric", month: "short" }
        : { day: "numeric", month: "short", year: "numeric" };

    return date.toLocaleDateString(SCREEN_LANGUAGE, options);
}
