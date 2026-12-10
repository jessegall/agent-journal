<script setup lang="ts">
import { computed } from "vue";
import type { ProjectExportListItemData } from "@shared/CoreTypes";
import Button from "@components/button/Button.vue";
import { sendPageAction } from "@shared/pageActions";
import { connect, reattach } from "@generated/routes/connections/projects";
import { PROJECT_READER_PROPS } from "@shared/projectReaderProps";

const FOLDER_PROPS = ["projects", "results", "selectedKey", "exportItems"];

/**
 * A linked folder's state as a reader shows it, with the one action it offers: Connect a folder ready to connect,
 * Retry a failed one, Check again a connected one, Reattach a removed one.
 */
const props = defineProps<{ folder: ProjectExportListItemData }>();

const states: Record<NonNullable<ProjectExportListItemData["status"]>, string> = {
    preparing: "Connecting",
    ready: "Connected",
    failed: "Failed",
    removed: "Removed",
};
const state = computed(() => {
    if (!props.folder.isBound) return "Waiting for the updater";

    return props.folder.status === null ? "Ready to connect" : states[props.folder.status];
});
const actions: Record<NonNullable<ProjectExportListItemData["status"]>, string | null> = {
    preparing: null,
    ready: "Check again",
    failed: "Retry",
    removed: "Reattach",
};
const action = computed(() => {
    if (!props.folder.isBound) return null;
    if (props.folder.status === null) return "Connect";
    if (props.folder.status === "removed" && props.folder.projectId === null) return null;

    return actions[props.folder.status];
});

function act(): void {
    if (props.folder.status === "removed" && props.folder.projectId) {
        sendPageAction(reattach(props.folder.projectId), {}, { only: [...FOLDER_PROPS, ...PROJECT_READER_PROPS] });

        return;
    }

    const data = { exportId: props.folder.id, label: props.folder.name };
    sendPageAction(connect(), data, { only: [...FOLDER_PROPS, ...PROJECT_READER_PROPS] });
}
</script>

<template>
    <div class="flex items-center justify-between gap-3" data-folder-actions>
        <div class="min-w-0">
            <p class="truncate font-mono text-small text-text-2">{{ folder.machinePath }}</p>
            <p class="text-small text-text-3" data-folder-state>{{ state }}</p>
            <template v-if="folder.status === 'failed' && folder.diagnostic">
                <p class="text-small text-danger" role="alert">{{ folder.diagnostic }}</p>
            </template>
        </div>
        <template v-if="action">
            <Button size="small" variant="bordered" data-folder-action @click="act">{{ action }}</Button>
        </template>
    </div>
</template>
