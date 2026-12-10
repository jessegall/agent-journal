import { computed, reactive, watch, type WatchSource } from "vue";
import type { TaskLogsData, TaskStreamEntryData, TaskStreamPageData } from "@generated/types/tasks";
import { useRecordQuery } from "@shared/useRecordQuery";

/** The query value that names the cursor of the older logs page, as TaskRequest::LOGS_BEFORE. */
const LOGS_BEFORE = "logs_before";

/**
 * Projects the live head onto the scroll's older entries, deferring fresh entries while the reader is in history.
 */
export function useTaskLogs(
    incoming: WatchSource<TaskLogsData | undefined>,
    older: () => TaskStreamPageData | undefined,
) {
    const reload = useRecordQuery();
    const logs = reactive({
        head: [] as TaskStreamEntryData[],
        waiting: [] as TaskStreamEntryData[],
        olderBefore: undefined as string | undefined,
        status: "idle" as "idle" | "loading" | "shown" | "failed" | "restricted",
    });
    const entries = computed(() => {
        if (logs.status === "restricted") return [];

        const headIds = new Set(logs.head.map((entry) => entry.id));

        return [...(older()?.entries ?? []).filter((entry) => !headIds.has(entry.id)), ...logs.head];
    });

    watch(incoming, (data) => {
        if (data === undefined) return;

        if (logs.head.length > 0 && older()?.entries.length) {
            const known = new Set([...logs.head, ...logs.waiting].map((entry) => entry.id));
            logs.waiting.push(...data.newest.entries.filter((entry) => !known.has(entry.id)));
        } else {
            const head = new Map(logs.head.map((entry) => [entry.id, entry]));
            data.newest.entries.forEach((entry) => head.set(entry.id, entry));
            logs.head = [...head.values()];
            logs.olderBefore = data.newest.olderBefore;
        }

        logs.status = "shown";
    }, { immediate: true });

    function failed(): false {
        logs.status = "failed";

        return false;
    }

    function refused(response: { status: number }): false {
        if (response.status === 403 || response.status === 404) {
            logs.status = "restricted";
            logs.head = [];
            logs.waiting = [];

            return false;
        }

        return failed();
    }

    function retry(): void {
        logs.status = "loading";
        reload({}, {
            only: ["logs"],
            onNetworkError: failed,
            onHttpException: refused,
        });
    }

    /** The first older page starts at the head's cursor; later pages continue from the installed older page. */
    function firstOlder(): void {
        if (logs.olderBefore === undefined) return;

        reload({ [LOGS_BEFORE]: logs.olderBefore }, {
            only: ["olderLogs"],
            preserveUrl: true,
            onNetworkError: failed,
            onHttpException: refused,
        });
    }

    function open(): void {
        if (logs.status === "idle") retry();
    }

    function revealWaiting(): void {
        logs.head.push(...logs.waiting);
        logs.waiting = [];
    }

    return { logs, entries, open, firstOlder, revealWaiting, retry, failed, refused };
}
