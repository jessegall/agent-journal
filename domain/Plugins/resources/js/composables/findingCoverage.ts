import type { PluginCoverageData } from "@generated/types/plugins";

/** The coverage of a run that left files or rules out; none for a whole one. */
export function incompleteCoverage(report: PluginCoverageData | null): PluginCoverageData | null {
    return report !== null && report.missedFiles + report.skipped.length > 0 ? report : null;
}
