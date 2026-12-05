<script setup lang="ts">
import { computed } from "vue";
import type { ProjectExportListItemData } from "@shared/CoreTypes";
import IconStatusMark, { type IconStatus } from "@components/icon/IconStatusMark.vue";
import ListItem from "@components/list/ListItem.vue";
import ProjectIcon from "./ProjectIcon.vue";

/**
 * A folder linked on this machine as the list shows it: its name, then its path, or why it failed. Its state is the
 * mark on its icon, named for a screen reader: a check once connected, a spinner while it connects or waits, an alert
 * when it failed. Its actions are in the reader the row opens.
 */
const props = defineProps<{ folder: ProjectExportListItemData; label?: string; selected?: boolean }>();
const emit = defineEmits<{ open: [projectId: string]; openFolder: [folderId: string] }>();

type FolderState = { label: string; mark: IconStatus | null };

const states: Record<NonNullable<ProjectExportListItemData["status"]>, FolderState> = {
    preparing: { label: "Connecting", mark: "busy" },
    ready: { label: "Connected", mark: "done" },
    failed: { label: "Failed", mark: "failed" },
    removed: { label: "Removed", mark: null },
};

const state = computed((): FolderState => {
    if (!props.folder.isBound) return { label: "Waiting for the updater", mark: "busy" };

    return props.folder.status === null ? { label: "Ready to connect", mark: null } : states[props.folder.status];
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
    <ListItem opens :selected="selected" variant="two" data-exported-folder @click="openProject">
        <template #lead>
            <ProjectIcon name="folder-link">
                <template v-if="state.mark !== null">
                    <IconStatusMark :status="state.mark" :label="state.label" data-exported-folder-status />
                </template>
            </ProjectIcon>
        </template>
        <template #title>{{ label ?? folder.name }}</template>
        <template #subline>
            <template v-if="failure"
                ><span class="text-danger" role="alert">{{ failure }}</span></template
            >
            <template v-else
                ><span class="font-mono [overflow-wrap:anywhere]">{{ folder.machinePath }}</span></template
            >
        </template>
    </ListItem>
</template>
