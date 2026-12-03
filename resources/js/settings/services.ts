import type { InstallationUpdateData } from "@shared/CoreTypes";
import type { ServiceRowData } from "@generated/types/settings";
import type { StateTone } from "@components/feedback/StateBadge.vue";

export const SERVICES_SECTION = "services";
export const UPDATER_SERVICE = "updater";

type UpdateProgress = { edge: string; step?: number; detail?: string; failedAt?: string };
const WORKING_EDGE = "border-t-status-working";
const FAILED_EDGE = "border-t-danger";

export const updateProgress: Record<InstallationUpdateData["step"], UpdateProgress> = {
    building: { edge: WORKING_EDGE, step: 1, detail: "Building the new images. The application keeps working." },
    installing: { edge: WORKING_EDGE, step: 2, detail: "Migrating the database and installing the new code." },
    restarting: {
        edge: WORKING_EDGE, step: 3, detail: "This page goes quiet for a few seconds and reconnects by itself.",
    },
    done: { edge: "border-t-tone-good" },
    "failed-building": { edge: FAILED_EDGE, failedAt: "building" },
    "failed-installing": { edge: FAILED_EDGE, failedAt: "installing" },
    "failed-restarting": { edge: FAILED_EDGE, failedAt: "restarting" },
};

export function serviceState(row: ServiceRowData, isReported: boolean, isUpdating: boolean): {
    label: string;
    tone: StateTone;
} {
    if (isUpdating && row.name === UPDATER_SERVICE) return { label: "Updating", tone: "busy" };
    if (!isReported) return { label: "Not reporting", tone: "waiting" };
    if (row.isRunning) return { label: "Running", tone: "good" };
    if (row.state === "done") return { label: "Done", tone: "quiet" };

    const exit = row.detail?.match(/^Exited \((\d+)\)/i)?.[1];
    if (exit !== undefined) return { label: `Exited (${exit})`, tone: exit === "0" ? "quiet" : "danger" };

    return { label: row.state.charAt(0).toUpperCase() + row.state.slice(1).replaceAll("-", " "), tone: "danger" };
}
