import type {
    AccountMonthCostData,
    AccountThreadTokensData,
    AccountUsageData,
    AccountUsageWindowData,
    UsageWindowSlot,
} from '@generated/types/accounts';
import {
    count,
    dateTimeWithZone,
    dollars,
    monthInUtc,
    weekday,
} from '@library/format';

/**
 * What an account's usage shows: the one line of its row and the details of its settings, chosen from the readings
 * its drivers reported. Every choice takes the current time, so the page can choose again when a window resets.
 */

const minutesOfWeek = 10080;
const minutesOfFiveHours = 300;

const slotLabel: Record<UsageWindowSlot, string> = {
    five_hour: '5-hour',
    seven_day: 'Week',
    primary: 'Primary',
    secondary: 'Secondary',
};

/**
 * The order a row prefers its window in after the week: a secondary before a primary window, the five-hour window
 * last.
 */
const slotPreference: Record<UsageWindowSlot, number> = {
    seven_day: 0,
    secondary: 1,
    primary: 2,
    five_hour: 3,
};

/**
 * The name of a window from its real length: Week, 5-hour, or the length in words; the slot's own name when the
 * length was not reported.
 */
export function windowLabel(window: AccountUsageWindowData): string {
    const minutes = window.windowMinutes;

    if (minutes === null) {
        return slotLabel[window.slot];
    }

    if (minutes === minutesOfWeek) {
        return 'Week';
    }

    if (minutes === minutesOfFiveHours) {
        return '5-hour';
    }

    return lengthInWords(minutes);
}

function lengthInWords(minutes: number): string {
    if (minutes % 1440 === 0) {
        return `${minutes / 1440}-day`;
    }

    if (minutes % 60 === 0) {
        return `${minutes / 60}-hour`;
    }

    return `${minutes}-minute`;
}

function isWeek(window: AccountUsageWindowData): boolean {
    if (window.windowMinutes === null) {
        return window.slot === 'seven_day';
    }

    return window.windowMinutes === minutesOfWeek;
}

/**
 * A window whose driver reported how much of it is used.
 */
type MeasuredWindow = AccountUsageWindowData & { usedPercent: number };

function isMeasured(window: AccountUsageWindowData): window is MeasuredWindow {
    return window.usedPercent !== null;
}

/**
 * Whether a window's reading still holds: its reset, if it named one, has not passed.
 */
export function isCurrent(window: AccountUsageWindowData, now: Date): boolean {
    return window.resetsAt === null || new Date(window.resetsAt) > now;
}

/**
 * The window a row shows: the week when it holds, else the other windows in their order; never one past its reset.
 */
export function rowWindow(
    usage: AccountUsageData,
    now: Date,
): MeasuredWindow | null {
    const current = usage.windows
        .filter(isMeasured)
        .filter((window) => isCurrent(window, now));
    const ranked = [...current].sort((one, other) => rank(one) - rank(other));

    return ranked[0] ?? null;
}

function rank(window: AccountUsageWindowData): number {
    return isWeek(window) ? -1 : slotPreference[window.slot];
}

function percentOf(window: MeasuredWindow): string {
    return `${Math.round(window.usedPercent)}%`;
}

export function windowLine(window: MeasuredWindow): string {
    const used = `${windowLabel(window)} ${percentOf(window)} used`;

    if (window.resetsAt === null) {
        return `Last observed: ${used}`;
    }

    return `${used}, resets ${weekday(window.resetsAt)}`;
}

export function costLine(cost: AccountMonthCostData): string {
    return `Est. ${costInDollars(cost)} this month`;
}

/**
 * The month's estimate in dollars; the server sends the amount as a decimal string.
 */
function costInDollars(cost: AccountMonthCostData): string {
    return dollars(Number(cost.usd));
}

function tokens(total: number): string {
    return `${count(total)} tokens`;
}

export function threadLine(thread: AccountThreadTokensData): string {
    return `Latest thread: ${tokens(thread.total)}`;
}

/**
 * The readings that hold at this instant, which the row and its settings both read: a month's estimate only for
 * the current UTC month, so the rollover hides last month's at once, even while a refresh fails.
 */
export function currentReadings(
    usage: AccountUsageData,
    now: Date,
): AccountUsageData {
    const monthStart = usage.monthCost?.monthStart;
    const isThisMonth =
        monthStart !== undefined &&
        new Date(monthStart).getUTCFullYear() === now.getUTCFullYear() &&
        new Date(monthStart).getUTCMonth() === now.getUTCMonth();

    if (usage.monthCost === undefined || isThisMonth) {
        return usage;
    }

    const { monthCost: _lastMonth, ...rest } = usage;

    return rest;
}

/**
 * The one usage line of a row: the current month's estimate, else its current measured window, else its latest
 * thread; none for an account without a current reading.
 */
export function usageLine(
    reported: AccountUsageData | undefined,
    now: Date,
): string | null {
    if (reported === undefined) {
        return null;
    }

    const usage = currentReadings(reported, now);

    if (usage.monthCost !== undefined) {
        return costLine(usage.monthCost);
    }

    const window = rowWindow(usage, now);

    if (window !== null) {
        return windowLine(window);
    }

    if (usage.latestThread !== undefined) {
        return threadLine(usage.latestThread);
    }

    return null;
}

export interface UsageFact {
    term: string;
    value: string;
}

/**
 * Each window with its name and value together, its reset or the reset it passed, and when it was observed; a window
 * the driver named only by its reset shows that date and when it was seen, with no share used.
 */
export function windowFacts(usage: AccountUsageData, now: Date): UsageFact[] {
    return usage.windows
        .filter((window) => isMeasured(window) || window.resetsAt !== null)
        .map((window) => ({
            term: windowLabel(window),
            value: isMeasured(window)
                ? windowValue(window, now)
                : resetOnlyValue(window),
        }));
}

function resetOnlyValue(window: AccountUsageWindowData): string {
    return `resets ${dateTimeWithZone(String(window.resetsAt))}, observed ${dateTimeWithZone(window.observedAt)}`;
}

function windowValue(window: MeasuredWindow, now: Date): string {
    const observed = `observed ${dateTimeWithZone(window.observedAt)}`;

    if (window.resetsAt === null) {
        return `${percentOf(window)} used, ${observed}`;
    }

    if (!isCurrent(window, now)) {
        return `${percentOf(window)} used before it reset ${dateTimeWithZone(window.resetsAt)}, ${observed}`;
    }

    return `${percentOf(window)} used, resets ${dateTimeWithZone(window.resetsAt)}, ${observed}`;
}

/**
 * The month's estimate: the amount, the UTC month it covers and its last observation.
 */
export function costFacts(cost: AccountMonthCostData): UsageFact[] {
    return [
        { term: 'Estimated cost', value: costInDollars(cost) },
        { term: 'Month', value: `${monthInUtc(cost.monthStart)}, UTC` },
        { term: 'Last observed', value: dateTimeWithZone(cost.lastObservedAt) },
    ];
}

/**
 * The latest thread's total and only the parts of it the driver reported.
 */
export function threadFacts(thread: AccountThreadTokensData): UsageFact[] {
    const parts: [string, number | null][] = [
        ['Input', thread.input],
        ['Cached input', thread.cachedInput],
        ['Output', thread.output],
        ['Reasoning output', thread.reasoningOutput],
        ['Last turn', thread.lastTurnTotal],
    ];
    const reported = parts
        .filter((part): part is [string, number] => part[1] !== null)
        .map(([term, count]) => ({ term, value: tokens(count) }));

    return [
        { term: 'Latest thread', value: tokens(thread.total) },
        ...reported,
        { term: 'Observed', value: dateTimeWithZone(thread.observedAt) },
    ];
}
