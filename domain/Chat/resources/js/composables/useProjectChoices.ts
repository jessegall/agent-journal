import type { WorkspaceMode } from "@shared/CoreTypes";
import { computed, ref } from "vue";

export function useProjectChoices(
    first: readonly { projectId: string; mode: WorkspaceMode }[],
    firstMain: string | null,
) {
    const chosen = ref([...first]);
    const mainProjectId = ref(firstMain ?? first[0]?.projectId ?? null);

    function toggle(projectId: string, isOn: boolean): void {
        if (isOn) {
            chosen.value = [...chosen.value, { projectId, mode: "direct" }];
            mainProjectId.value ??= projectId;
            return;
        }

        chosen.value = chosen.value.filter((project) => project.projectId !== projectId);

        if (mainProjectId.value === projectId) {
            mainProjectId.value = chosen.value[0]?.projectId ?? null;
        }
    }

    function setMode(projectId: string, mode: WorkspaceMode): void {
        chosen.value = chosen.value.map((project) => (project.projectId === projectId ? { projectId, mode } : project));
    }

    function makeMain(projectId: string): void {
        mainProjectId.value = projectId;
    }

    const body = computed(() => ({ projects: chosen.value, mainProjectId: mainProjectId.value }));

    return { chosen, toggle, setMode, makeMain, body };
}
