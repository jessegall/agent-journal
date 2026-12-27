import { useHistoryScope } from "@shared/scopedHistoryKey";
import { startingCopyOf, type StartingCopy } from "../scriptDrafts";

/**
 * What the editor of the script opens with for whoever looks at the page.
 */
export function useStartingCopy(script: { id: string; source: string }): StartingCopy {
    return startingCopyOf(useHistoryScope().value, script.id, script.source);
}
