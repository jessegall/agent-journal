import type { AgentState } from "@library/DriverMark";
import type { SubagentStatus } from "@library/CoreTypes";

/** The dot a job's standing shows: work, a child waiting with its report owed, a failure, or rest once it ended. */
export function stateOf(status: SubagentStatus): AgentState {
    if (status === "starting" || status === "working") return "working";
    if (status === "waiting") return "waiting";
    if (status === "failed" || status === "timed_out") return "failed";

    return "idle";
}

/** The word a job's standing reads as beside its child's name. */
export const STATUS_WORDS: Record<SubagentStatus, string> = {
    starting: "Starting",
    working: "Working",
    waiting: "Report owed",
    reported: "Reported",
    failed: "Failed",
    cancelled: "Stopped",
    timed_out: "Timed out",
};

/** What a job's banner says: why it ended without a report, that its report is still owed, or nothing. */
export const BANNERS: Record<SubagentStatus, "reason" | "owed" | null> = {
    starting: null,
    working: null,
    waiting: "owed",
    reported: null,
    failed: "reason",
    cancelled: "reason",
    timed_out: "reason",
};
