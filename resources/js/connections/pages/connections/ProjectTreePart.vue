<script setup lang="ts">
import type { ProjectTreeEntryData, ProjectWindowData } from '@generated/types/connections';
import RowSkeleton from '@library/RowSkeleton';
import SwitchCase from '@library/SwitchCase';
import { useFileOpener } from '@library/fileOpener';
import ProjectTree from '@library/ProjectTree';
import { useWindowReload } from '@library/useWindowQuery';
import { computed, ref } from 'vue';
import { usePendingPoll } from '../../usePendingPoll';

/**
 * The connected project's files as a tree. While the host has not answered it shows a skeleton and asks again every
 * 700 ms, ten times at most, then offers Retry. An opened folder is read with the others still open, and a file opens
 * as a window of its own.
 */
const props = defineProps<ProjectWindowData>();
// A new object per answer, so the pending poll sees every answer, also two that are alike.
const data = computed(() => ({ ...props }));
const openFile = useFileOpener();

const reload = useWindowReload();
const openFolders = ref<string[]>(openedIn(data.value.entries));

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
    () => data.value,
    () => data.value.status === 'pending' || isLoadingIn(data.value.entries),
    ask,
);
/**
 * What the window shows: the reading placeholder while the host has not answered, or the project's state, whose tree
 * shows for every state without a look of its own.
 */
const shown = computed(() => (data.value.status === 'pending' && !isAbandoned.value ? 'reading' : data.value.status));

const treeState = computed(() => (data.value.status === 'failed' || isAbandoned.value ? 'failed' : 'ready'));

function changeOpen(paths: string[]): void {
    openFolders.value = paths;
    restart();
    ask();
}
</script>

<template>
    <section aria-label="Project" class="flex h-full flex-col overflow-auto">
        <SwitchCase :value="shown">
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
