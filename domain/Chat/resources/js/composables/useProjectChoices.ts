import type { WorkspaceMode } from "@shared/CoreTypes";
import { computed, ref } from "vue";

export function useProjectChoices(
    first: readonly { projectId: string; mode: WorkspaceMode }[],
    firstMain: string | null,
) {
    const chosen = ref([...first]);
    const mainProjectId = ref<string | null>(firstMain ?? first[0]?.projectId ?? null);

    /** Starts over from these projects, as when the agent's current projects arrive. */
    function reset(projects: readonly { projectId: string; mode: WorkspaceMode }[], main: string | null): void {
        chosen.value = [...projects];
        mainProjectId.value = main ?? projects[0]?.projectId ?? null;
    }

    function remove(projectId: string): void {
        chosen.value = chosen.value.filter((project) => project.projectId !== projectId);

        if (mainProjectId.value === projectId) {
            mainProjectId.value = chosen.value[0]?.projectId ?? null;
        }
    }

    function setMode(projectId: string, mode: WorkspaceMode | "off"): void {
        if (mode === "off") {
            remove(projectId);
            return;
        }

        if (chosen.value.some((project) => project.projectId === projectId)) {
            chosen.value = chosen.value.map((project) => project.projectId === projectId ? { projectId, mode } : project);
            return;
        }

        chosen.value = [...chosen.value, { projectId, mode }];
        mainProjectId.value ??= projectId;
    }

    function makeMain(projectId: string): void {
        mainProjectId.value = projectId;
    }

    /** One project chosen alone, or none, as the new chat form picks it. */
    function choose(projectId: string | null): void {
        chosen.value = projectId === null ? [] : [{ projectId, mode: "direct" }];
        mainProjectId.value = projectId;
    }

    const body = computed(() => ({ projects: chosen.value, mainProjectId: mainProjectId.value }));

    return { chosen, setMode, makeMain, choose, reset, body };
}
