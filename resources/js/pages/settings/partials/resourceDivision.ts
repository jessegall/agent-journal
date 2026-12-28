import type { ResourceCountsData, ResourceDivisionData } from "@/generated/types/core";

/**
 * The sums behind the sliders of the Resources section, all in megabytes.
 */

const GIGABYTE = 1024;

/**
 * The values a slider stops at: each gigabyte from the least on, the most, and the extra ones within them.
 */
export function stopsBetween(least: number, most: number, extra: number[] = []): number[] {
    const stops = new Set([most, ...extra.filter((value) => value >= least && value <= most)]);

    for (let value = least; value <= most; value += GIGABYTE) stops.add(value);

    return [...stops].sort((first, second) => first - second);
}

/**
 * Whole numbers from the least to the most.
 */
/** The chosen number at once that stands for no limit. */
export const NO_LIMIT = 0;

export function numbersBetween(least: number, most: number): number[] {
    return Array.from({ length: most - least + 1 }, (_, index) => least + index);
}

/**
 * How that much memory for Docker is divided: the largest known division that fits in it.
 */
export function divisionOf(total: number, divisions: ResourceDivisionData[]): ResourceDivisionData {
    const fitting = divisions.findLast((division) => division.total <= total) ?? divisions[0];

    return fitting ?? { total, services: 0, free: 0, agents: total };
}

/**
 * How many agents and commands run at once in that much memory.
 */
export function countsOf(memory: number, counts: ResourceCountsData[]): { agents: number; commands: number } {
    return counts.findLast((count) => count.memory <= memory) ?? { agents: 1, commands: 1 };
}

/**
 * The amount in gigabytes with one decimal, or without any for a whole number of them when asked.
 */
export function gigabytes(megabytes: number, isWholePlain = false): string {
    const amount = megabytes / GIGABYTE;

    return isWholePlain && Number.isInteger(amount) ? String(amount) : amount.toFixed(1);
}

/**
 * The megabytes in a typed number of gigabytes, such as 11.5 or 11,5; none for anything else and for less than one.
 */
export function megabytesIn(text: string): number | null {
    const amount = Number(text.trim().replace(",", "."));

    return Number.isFinite(amount) && amount >= 1 ? Math.round(amount * GIGABYTE) : null;
}

/**
 * A typed whole number from one on; none for anything else.
 */
export function wholeNumberIn(text: string): number | null {
    const amount = Number(text.trim());

    return Number.isInteger(amount) && amount >= 1 ? amount : null;
}
