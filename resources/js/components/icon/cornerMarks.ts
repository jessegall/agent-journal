import type { IconStatus } from "@/generated/types/core";

/** The marks that can stand on the corner of an icon. */
export type CornerMark = "waiting" | "failed" | "done" | "working" | "resting" | "built-in" | "changed" | "plugin";

/**
 * The mark of each status, the same wherever an icon has one. A place that shows a status in another way as well leaves
 * its mark out.
 */
export const CORNER_MARKS: Partial<Record<IconStatus, CornerMark>> = {
    waiting: "waiting",
    testing: "waiting",
    resting: "resting",
    failed: "failed",
    done: "done",
    working: "working",
};
