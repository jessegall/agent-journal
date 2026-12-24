import type { HealthStatus } from "@/generated/types/core";

/** The tone in which the line of a measure shows what lies above its limit, or near it. */
export const LINE_TONES: Record<HealthStatus, "danger" | "warn" | undefined> = {
    over: "danger",
    near: "warn",
    ignored: undefined,
    fine: undefined,
};

/** The colour of a value that is over its limit or near it. */
export const VALUE_COLORS: Record<HealthStatus, string> = {
    over: "font-medium text-danger-text",
    near: "font-medium text-tone-warn",
    ignored: "font-medium text-text",
    fine: "text-text",
};

/** The columns of the list of measures: fewer beside an open panel, and only the line and the value on a phone. */
export const MEASURE_COLUMNS = [
    "grid w-full items-center gap-x-5 border-b border-line px-8",
    "grid-cols-[minmax(0,1.15fr)_92px_74px_minmax(120px,1.5fr)_124px]",
    "min-[761px]:@max-[640px]/health:grid-cols-[minmax(0,1fr)_84px_116px]",
    "min-[761px]:@max-[640px]/health:gap-x-4 min-[761px]:@max-[640px]/health:pr-5",
    "max-[760px]:grid-cols-[minmax(0,1fr)_90px_84px] max-[760px]:gap-x-3.5 max-[760px]:px-4",
];

/** What a column of the list leaves out beside an open panel. */
export const HIDDEN_BESIDE_PANEL = "min-[761px]:@max-[640px]/health:hidden";
