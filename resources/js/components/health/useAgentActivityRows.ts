import { computed, shallowRef, type ComputedRef } from "vue";
import type { AgentActivityData, AgentActivityRowData } from "@generated/types/core";
import { useViewerEvent } from "@shared/useViewerEvent";

const ROWS_SHOWN = ".AgentActivityShown";

type RowsShown = { subject: string; rows: AgentActivityRowData[] };

/** The rows by the number of starts, the unknown ones last. */
function busiestFirst(rows: AgentActivityRowData[]): AgentActivityRowData[] {
    return rows.toSorted((one, other) => (other.starts ?? -1) - (one.starts ?? -1));
}

/**
 * The rows of a table of what agents do, with each row that came in a broadcast since in its place.
 */
export function useAgentActivityRows(
    activity: () => AgentActivityData,
    subject: () => string,
): ComputedRef<AgentActivityRowData[]> {
    const changed = shallowRef(new Map<string, AgentActivityRowData>());

    useViewerEvent<RowsShown>(ROWS_SHOWN, (shown) => {
        if (shown.subject !== subject()) return;

        changed.value = new Map([...changed.value, ...shown.rows.map((row) => [row.key, row] as const)]);
    });

    return computed(() => {
        const read = activity().items.map((row) => [row.key, row] as const);

        return busiestFirst([...new Map([...read, ...changed.value]).values()]);
    });
}
