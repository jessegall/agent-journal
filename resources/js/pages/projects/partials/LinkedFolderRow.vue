<script setup lang="ts">
import { computed } from "vue";
import type { ProjectExportRowData } from "@shared/CoreTypes";
import Icon from "@components/icon/Icon.vue";
import ListRow from "@components/list/ListRow.vue";
import Spinner from "@components/feedback/Spinner.vue";
import ProjectIcon from "./ProjectIcon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";

/**
 * A folder linked on this machine as the list shows it: its name, then its path, or why it failed. Its state is the
 * mark on its icon, named for a screen reader: a check once connected, a spinner while it connects or waits, an alert
 * when it failed. Its actions are in the reader the row opens.
 */
const props = defineProps<{ folder: ProjectExportRowData; label?: string; selected?: boolean }>();
const emit = defineEmits<{ open: [projectId: string]; openFolder: [folderId: string] }>();

const states: Record<NonNullable<ProjectExportRowData["status"]>, { label: string; mark: string }> = {
    preparing: { label: "Connecting", mark: "busy" },
    ready: { label: "Connected", mark: "done" },
    failed: { label: "Failed", mark: "failed" },
    removed: { label: "Removed", mark: "none" },
};

const state = computed(() => {
    if (!props.folder.isBound) return { label: "Waiting for the updater", mark: "busy" };

    return props.folder.status === null ? { label: "Ready to connect", mark: "none" } : states[props.folder.status];
});
const failure = computed(() => (props.folder.status === "failed" ? props.folder.diagnostic : null));

/** A folder that belongs to a project opens that project in the reader; one that is no project yet opens itself. */
function openProject(): void {
    if (props.folder.projectId !== null) {
        emit("open", props.folder.projectId);

        return;
    }

    emit("openFolder", props.folder.id);
}
</script>

<template>
    <ListRow opens :selected="selected" variant="two" data-exported-folder
        @click="openProject">
        <template #lead>
            <ProjectIcon name="folder-link">
                <span class="absolute -right-1 -bottom-1 grid size-3.5 place-items-center rounded-full bg-bg" role="img" :aria-label="state.label"
                    :title="state.label" data-exported-folder-status>
                    <SwitchCase :value="state.mark">
                        <template #done><Icon name="tick" :size="11" class="text-tone-good" /></template>
                        <template #failed><Icon name="alert" :size="11" class="text-danger" /></template>
                        <template #busy><Spinner /></template>
                    </SwitchCase>
                </span>
            </ProjectIcon>
        </template>
        <template #title>{{ label ?? folder.name }}</template>
        <template #subline>
            <template v-if="failure"><span class="text-danger" role="alert">{{ failure }}</span></template>
            <template v-else><span class="font-mono [overflow-wrap:anywhere]">{{ folder.machinePath }}</span></template>
        </template>
    </ListRow>
</template>
