import type { ChartCell } from "@components/reading/chartText";

/** The shapes of the marks, in the order the names take them. */
export const SHAPES = ["circle", "square", "triangle", "diamond", "ring"] as const;

const COLORS = ["text-progress", "text-sx-key", "text-sx-lit", "text-sx-str", "text-tone-commit"];

const FILLS = [
    "bg-current",
    "[background:repeating-linear-gradient(135deg,currentColor_0_3px,color-mix(in_srgb,currentColor_60%,var(--bg-2))_3px_6px)]",
    "[background:color-mix(in_srgb,currentColor_22%,var(--bg-2))] shadow-[inset_0_0_0_1.5px_currentColor]",
    "[background:repeating-linear-gradient(45deg,currentColor_0_1.5px,color-mix(in_srgb,currentColor_35%,var(--bg-2))_1.5px_5px)]",
    "[background:radial-gradient(circle,currentColor_1.3px,transparent_1.6px)_0_0/5px_5px,color-mix(in_srgb,currentColor_35%,var(--bg-2))]",
];

/** Whether a name is past the colours, and so is grey. */
export function isGrey(series: number): boolean {
    return series >= COLORS.length;
}

export function colorOf(series: number): string {
    return COLORS[series] ?? "text-text-3";
}

export function shapeOf(series: number): (typeof SHAPES)[number] {
    return SHAPES[series % SHAPES.length];
}

export function fillOf(series: number): string {
    return FILLS[series % FILLS.length];
}

/** A number as it is shown: with its thousands apart and its unit, or a dash for a missing one. */
export function shownNumber({ written, value }: ChartCell): string {
    if (value === null) return "–";

    return written.replace(/\d+(?=\.|\D|$)/, (digits) => digits.replace(/\B(?=(\d{3})+$)/g, ","));
}

/** The longest of some words, which keeps the room for each of them. */
export function longestOf(words: string[]): string {
    return words.reduce((longest, word) => (word.length > longest.length ? word : longest), "");
}

/** A round number of a scale with its thousands apart. */
export function numberText(value: number): string {
    return value.toLocaleString("en-US", { maximumFractionDigits: 10 });
}
