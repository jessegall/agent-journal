import type { WorkspaceMode } from "@shared/CoreTypes";
import { computed, ref } from "vue";

export function useProjectChoices(
    first: readonly { projectId: string; mode: WorkspaceMode }[],
    firstMain: string | null,
) {
    const selected = ref([...first]);
    const mainProjectId = ref<string | null>(firstMain ?? first[0]?.projectId ?? null);

    /** Starts over from these projects, as when the agent's current projects arrive. */
    function reset(projects: readonly { projectId: string; mode: WorkspaceMode }[], main: string | null): void {
        selected.value = [...projects];
        mainProjectId.value = main ?? projects[0]?.projectId ?? null;
    }

    function remove(projectId: string): void {
        selected.value = selected.value.filter((project) => project.projectId !== projectId);

        if (mainProjectId.value === projectId) {
            mainProjectId.value = selected.value[0]?.projectId ?? null;
        }
    }

    function setMode(projectId: string, mode: WorkspaceMode | "off"): void {
        if (mode === "off") {
            remove(projectId);
            return;
        }

        if (selected.value.some((project) => project.projectId === projectId)) {
            selected.value = selected.value.map((project) => project.projectId === projectId ? { projectId, mode } : project);
            return;
        }

        selected.value = [...selected.value, { projectId, mode }];
        mainProjectId.value ??= projectId;
    }

    function makeMain(projectId: string): void {
        mainProjectId.value = projectId;
    }

    /** One project chosen alone, or none, as the new chat form picks it. */
    function choose(projectId: string | null): void {
        selected.value = projectId === null ? [] : [{ projectId, mode: "direct" }];
        mainProjectId.value = projectId;
    }

    const body = computed(() => ({ projects: selected.value, mainProjectId: mainProjectId.value }));

    return { chosen: selected, setMode, makeMain, choose, reset, body };
}
