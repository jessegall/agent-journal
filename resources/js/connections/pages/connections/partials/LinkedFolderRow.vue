<script setup lang="ts">
import { computed } from "vue";
import type { ProjectExportRowData } from "@library/CoreTypes";
import Button from "@library/Button";
import Icon from "@library/Icon";
import IconButton from "@library/IconButton";
import ListRow from "@library/ListRow";
import StateBadge, { type StateTone } from "@library/StateBadge";

const props = defineProps<{ folder: ProjectExportRowData; selected?: boolean }>();
const emit = defineEmits<{
    connect: [folder: ProjectExportRowData];
    reattach: [projectId: string];
    open: [projectId: string];
}>();

const statuses: Record<NonNullable<ProjectExportRowData["status"]>, { label: string; tone: StateTone }> = {
    preparing: { label: "Connecting…", tone: "busy" },
    ready: { label: "Connected", tone: "good" },
    failed: { label: "Failed", tone: "danger" },
    removed: { label: "Removed", tone: "quiet" },
};

const name = computed(() => props.folder.machinePath.split(/[\\/]/).filter(Boolean).at(-1) ?? props.folder.id);
const state = computed(() => {
    if (!props.folder.isBound) return { label: "Waiting for the updater", tone: "waiting" } as const;

    return props.folder.status === null
        ? { label: "Ready to connect", tone: "quiet" } as const
        : statuses[props.folder.status];
});

/** A folder that belongs to a project opens that project in the reader, as a project row does. */
function openProject(): void {
    if (props.folder.projectId !== null) emit("open", props.folder.projectId);
}
</script>

<template>
    <ListRow static :opens="folder.projectId !== null" :selected="selected" variant="two" data-exported-folder
        class="gap-2.5 px-1.5" @click="openProject">
        <template #lead>
            <span class="relative grid size-8 shrink-0 place-items-center rounded-field border border-line bg-chip text-text-2">
                <Icon name="folder-link" :size="16" />
                <template v-if="folder.status === 'ready'">
                    <span class="absolute -right-0.5 -bottom-0.5 rounded-full bg-bg p-px text-tone-good">
                        <Icon name="tick" :size="11" />
                    </span>
                </template>
            </span>
        </template>
        <template #title>{{ name }}</template>
        <template #subline>
            Linked folder on this computer<template v-if="folder.status === 'ready'">, agents work in it</template>
        </template>
        <template #extra>
            <span class="font-mono text-badge text-text-3 [overflow-wrap:anywhere]">{{ folder.machinePath }}</span>
            <template v-if="folder.status === 'failed' && folder.diagnostic">
                <small class="text-badge text-danger" role="alert">{{ folder.diagnostic }}</small>
            </template>
        </template>
        <template #trail>
            <span class="flex max-w-[48%] shrink-0 flex-wrap items-center justify-end gap-1.5 text-right">
                <StateBadge v-bind="state" data-exported-folder-status />
                <template v-if="folder.status === 'ready'">
                    <IconButton icon="refresh" label="Check again" data-connect-folder @click.stop="emit('connect', folder)" />
                </template>
                <template v-else-if="folder.status === 'removed' && folder.projectId">
                    <Button size="small" variant="bordered" data-reattach-folder @click.stop="emit('reattach', folder.projectId)">
                        Reattach
                    </Button>
                </template>
                <template v-else-if="folder.isBound && (folder.status === null || folder.status === 'failed')">
                    <Button size="small" variant="bordered" data-connect-folder @click.stop="emit('connect', folder)">
                        {{ folder.status === "failed" ? "Retry" : "Connect" }}
                    </Button>
                </template>
            </span>
        </template>
    </ListRow>
</template>
