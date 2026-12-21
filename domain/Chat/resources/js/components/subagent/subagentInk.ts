import type { DriverMarkData } from "@generated/types/core";

/** The colour a subagent is drawn in: that of its driver, or a quiet grey for a driver whose mark has none. */
export function inkOf(mark: DriverMarkData | null): string {
    return mark?.hasBrandColours ? "var(--mark-claude)" : "var(--text-2)";
}
