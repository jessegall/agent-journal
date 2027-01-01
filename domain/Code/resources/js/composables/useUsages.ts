import { ref, shallowRef } from "vue";
import type { CodeAnswerData } from "@generated/types/code";
import type { ProjectReadRefusal, ProjectUsageData, ProjectUsagesData } from "@generated/types/projects";
import { useAskedSearch } from "./useAskedSearch";

/** A name in a file, both its line and column counted from 1. */
export type AskedName = { path: string; line: number; column: number };

/** Where the name at one place is declared and used, gathered as the reader goes through the files. */
export function useUsages(filesKey: string | null) {
    const subjects = shallowRef<string[] | null>(null);
    const rows = shallowRef<ProjectUsageData[]>([]);
    const searched = ref(0);
    const total = ref(0);
    const isSearching = ref(false);
    const isCut = ref(false);
    const refusal = ref<ProjectReadRefusal | null>(null);

    const channel = useAskedSearch(filesKey, ["usages"], hold);

    function ask({ path, line, column }: AskedName, choice = 0): void {
        stop();
        isSearching.value = true;
        channel.ask({ usagesOf: path, line, column: column - 1, choice });
    }

    function stop(): void {
        subjects.value = null;
        rows.value = [];
        searched.value = 0;
        total.value = 0;
        isSearching.value = false;
        isCut.value = false;
        refusal.value = null;
        channel.giveUp();
    }

    // Each slice adds its places to those before.
    function hold(answer: CodeAnswerData): void {
        const usages = answer.usages as ProjectUsagesData | null;

        if (usages === null) {
            refusal.value = answer.refusal;
            isSearching.value = answer.refusal === "preparing";

            return;
        }

        refusal.value = null;
        subjects.value = usages.subjects;
        rows.value = [...rows.value, ...usages.rows];
        searched.value = usages.searched;
        total.value = usages.total;
        isCut.value = isCut.value || usages.isCut;
        isSearching.value = usages.isReading || usages.next !== null;
    }

    return { subjects, rows, searched, total, isSearching, isCut, refusal, ask, stop };
}
