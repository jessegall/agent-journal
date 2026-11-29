<script setup lang="ts">
import type { ProjectTreeEntryData, ProjectWindowData } from '@generated/types/connections';
import Button from '@library/Button';
import EmptyState from '@library/EmptyState';
import RowSkeleton from '@library/RowSkeleton';
import SwitchCase from '@library/SwitchCase';
import { useFileOpener } from '@library/fileOpener';
import ProjectTree from '@library/ProjectTree';
import { useWindowReload } from '@library/useWindowQuery';
import { computed, ref } from 'vue';
import { usePendingPoll } from '../../usePendingPoll';

/**
 * The connected project's files as a tree on Home. While the host has not answered, the window shows the tree's
 * skeleton and asks again every 700 ms, ten times at most, then offers Retry. Opening a folder asks the server for
 * this window alone with the open folders, so a reload reads them too; a file opens as a window of its own on the desk.
 */
const props = defineProps<{ data: ProjectWindowData }>();
const openFile = useFileOpener();

const reload = useWindowReload();
const openFolders = ref<string[]>(openedIn(props.data.entries));

function openedIn(entries: ProjectTreeEntryData[]): string[] {
    return entries.flatMap((entry) => (entry.isOpen ? [entry.path, ...openedIn(entry.children)] : []));
}

function isLoadingIn(entries: ProjectTreeEntryData[]): boolean {
    return entries.some((entry) => entry.isLoading || isLoadingIn(entry.children));
}

function ask(): void {
    reload({ open: openFolders.value }, { onNetworkError: () => true, onHttpException: () => true });
}

const { isAbandoned, retry, restart } = usePendingPoll(
    () => props.data,
    () => props.data.status === 'pending' || isLoadingIn(props.data.entries),
    ask,
);
/**
 * What the window shows: the reading placeholder while the host has not answered, or the project's state, whose tree
 * shows for every state without a look of its own.
 */
const shown = computed(() => (props.data.status === 'pending' && !isAbandoned.value ? 'reading' : props.data.status));

const treeState = computed(() => (props.data.status === 'failed' || isAbandoned.value ? 'failed' : 'ready'));

function changeOpen(paths: string[]): void {
    openFolders.value = paths;
    restart();
    ask();
}
</script>

<template>
    <section aria-label="Project" class="flex h-full flex-col overflow-auto">
        <SwitchCase :value="shown">
            <template #none>
                <EmptyState icon="folder" title="No project is linked">
                    <Button variant="bordered" size="small" :href="data.connectAddress">Link a local project</Button>
                </EmptyState>
            </template>
            <template #offline>
                <div role="alert" class="flex flex-col items-start gap-2 p-4 text-body text-text-2">
                    <p>{{ data.machineLabel }} is not connected, so {{ data.projectLabel }} cannot be read.</p>
                    <Button variant="bordered" size="small" @click="retry">Retry</Button>
                </div>
            </template>
            <template #reading>
                <RowSkeleton label="Reading the project's files" :rows="6" />
            </template>
            <template #default>
                <ProjectTree
                    :entries="data.entries"
                    :state="treeState"
                    @update:open="changeOpen"
                    @open="openFile"
                    @retry="retry"
                />
            </template>
        </SwitchCase>
    </section>
</template>
