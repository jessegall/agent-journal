import type { StateTone } from "@components/feedback/StateBadge.vue";
import type { TaskStatus } from "@generated/types/tasks";

/**
 * How a task's state reads in a list and the tone of its badge.
 */
export const TASK_STATUS: Record<TaskStatus, { label: string; tone: StateTone }> = {
    open: { label: "Open", tone: "waiting" },
    started: { label: "Working", tone: "busy" },
    blocked: { label: "Blocked", tone: "warn" },
    finished: { label: "Done", tone: "good" },
    cancelled: { label: "Cancelled", tone: "quiet" },
};
