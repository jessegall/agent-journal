<script setup lang="ts">
import { computed } from "vue";
import type { ProjectExportRowData } from "@library/CoreTypes";
import Button from "@library/Button";
import Icon from "@library/Icon";
import IconButton from "@library/IconButton";
import ListRow from "@library/ListRow";
import Spinner from "@library/Spinner";
import ProjectIcon from "./ProjectIcon.vue";
import SwitchCase from "@library/SwitchCase";

/**
 * A folder linked on this computer as the list shows it: its name, then its path, or why it failed. Its state is the
 * mark on its icon, named for a screen reader: a check once connected, a spinner while it connects or waits, an alert
 * when it failed.
 */
const props = defineProps<{ folder: ProjectExportRowData; selected?: boolean }>();
const emit = defineEmits<{
    connect: [folder: ProjectExportRowData];
    reattach: [projectId: string];
    open: [projectId: string];
}>();

const states: Record<NonNullable<ProjectExportRowData["status"]>, { label: string; mark: string }> = {
    preparing: { label: "Connecting", mark: "busy" },
    ready: { label: "Connected", mark: "done" },
    failed: { label: "Failed", mark: "failed" },
    removed: { label: "Removed", mark: "none" },
};

const name = computed(() => props.folder.machinePath.split(/[\\/]/).filter(Boolean).at(-1) ?? props.folder.id);
const state = computed(() => {
    if (!props.folder.isBound) return { label: "Waiting for the updater", mark: "busy" };

    return props.folder.status === null ? { label: "Ready to connect", mark: "none" } : states[props.folder.status];
});
const failure = computed(() => (props.folder.status === "failed" ? props.folder.diagnostic : null));

/** A folder that belongs to a project opens that project in the reader, as a project row does. */
function openProject(): void {
    if (props.folder.projectId !== null) emit("open", props.folder.projectId);
}
</script>

<template>
    <ListRow static :opens="folder.projectId !== null" :selected="selected" variant="two" data-exported-folder
        @click="openProject">
        <template #lead>
            <ProjectIcon name="folder-link">
                <span class="absolute -right-0.5 -bottom-0.5 rounded-full bg-bg p-px" role="img" :aria-label="state.label"
                    :title="state.label" data-exported-folder-status>
                    <SwitchCase :value="state.mark">
                        <template #done><Icon name="tick" :size="11" class="text-tone-good" /></template>
                        <template #failed><Icon name="alert" :size="11" class="text-danger" /></template>
                        <template #busy><Spinner /></template>
                    </SwitchCase>
                </span>
            </ProjectIcon>
        </template>
        <template #title>{{ name }}</template>
        <template #subline>
            <template v-if="failure"><span class="text-danger" role="alert">{{ failure }}</span></template>
            <template v-else><span class="font-mono">{{ folder.machinePath }}</span></template>
        </template>
        <template #trail>
            <SwitchCase :value="folder.status ?? (folder.isBound ? 'unconnected' : 'waiting')">
                <template #ready>
                    <IconButton icon="refresh" label="Check again" data-connect-folder @click.stop="emit('connect', folder)" />
                </template>
                <template #removed>
                    <template v-if="folder.projectId">
                        <Button size="small" variant="bordered" data-reattach-folder
                            @click.stop="emit('reattach', folder.projectId)">Reattach</Button>
                    </template>
                </template>
                <template #failed>
                    <Button size="small" variant="bordered" data-connect-folder @click.stop="emit('connect', folder)">Retry</Button>
                </template>
                <template #unconnected>
                    <Button size="small" variant="bordered" data-connect-folder @click.stop="emit('connect', folder)">Connect</Button>
                </template>
            </SwitchCase>
        </template>
    </ListRow>
</template>
