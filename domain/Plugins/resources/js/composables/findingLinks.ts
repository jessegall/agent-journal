import type { FindingFilterData } from "@generated/types/plugins";
import { show } from "@generated/routes/plugins/checks";
import { index } from "@generated/routes/plugins/findings";

/** The check whose findings a page shows. */
export type FindingRun = { pluginId: string; runId: string };

/** What an address says beside the filter, such as the finding that is open. */
export type FindingPosition = { view?: "files"; at?: string; opened?: string; shown?: number };

/** The filter that leaves every finding. */
export const NO_FILTER: FindingFilterData = { rules: [], folder: null, name: null, isNew: false };

/** The address of the overview, narrowed by the filter. */
export function overviewHref(run: FindingRun, filter: FindingFilterData, position: FindingPosition = {}): string {
    return show.url({ plugin: run.pluginId, run: run.runId }, { query: queryOf(filter, position) });
}

/** The address of the page the findings the filter leaves are gone through on. */
export function findingsHref(run: FindingRun, filter: FindingFilterData, position: FindingPosition = {}): string {
    return index.url({ plugin: run.pluginId, run: run.runId }, { query: queryOf(filter, position) });
}

/** The filter as a request names it; what narrows nothing is left out. */
export function filterValues(filter: FindingFilterData): Record<string, string | string[] | boolean> {
    return {
        ...(filter.rules.length > 0 && { rule: filter.rules }),
        ...(filter.folder !== null && { folder: filter.folder }),
        ...(filter.name !== null && { name: filter.name }),
        ...(filter.isNew && { new: true }),
    };
}

function queryOf(
    filter: FindingFilterData,
    position: FindingPosition,
): Record<string, string | string[] | number | boolean> {
    const named = Object.entries(position).filter(([, value]) => value !== undefined);

    return { ...filterValues(filter), ...Object.fromEntries(named) };
}

/** Whether the filter leaves out any finding. */
export function isNarrowed(filter: FindingFilterData): boolean {
    return filter.rules.length > 0 || filter.folder !== null || filter.name !== null || filter.isNew;
}
