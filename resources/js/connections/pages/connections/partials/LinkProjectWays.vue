<script setup lang="ts">
import { computed, ref } from 'vue';
import Button from '@library/Button';

/**
 * The ways to link a project, in one row: by cloning a Git repository (the import form, a public address needs no
 * account and no tunnel), by choosing its folder on this computer, or with the line in a terminal. The folder and the
 * terminal need an install line, so they wait while this server cannot issue one, and the repository is chosen first.
 * Choosing a folder keeps only its name, shown literally, as a hint of where to run the line: no handle and no file
 * reaches the form. Cancelling the picker issues nothing.
 */
const props = defineProps<{ canIssueLine: boolean }>();

type Way = 'repository' | 'folder' | 'terminal';

const way = ref<Way>(props.canIssueLine ? 'terminal' : 'repository');
const pickedFolder = ref('');
const notice = ref<string | null>(null);
const canPickFolders = computed(() => typeof window !== 'undefined' && 'showDirectoryPicker' in window);

function clearNotice(): void {
    notice.value = null;
}

async function chooseFolder(): Promise<void> {
    clearNotice();

    try {
        const picker = (window as unknown as { showDirectoryPicker: (options: { mode: 'read' }) => Promise<{ name: string }> })
            .showDirectoryPicker;
        const folder = await picker({ mode: 'read' });
        pickedFolder.value = folder.name;
        way.value = 'folder';
    } catch (error) {
        if (error instanceof DOMException && error.name === 'AbortError') {
            notice.value = 'No folder was chosen, so no line was made.';

            return;
        }

        notice.value = 'This browser could not open the folder picker: use the terminal instead.';
    }
}
</script>

<template>
    <div class="flex flex-col gap-3" data-link-project-ways>
        <div class="flex flex-wrap gap-2" role="group" aria-label="How to link a project">
            <Button
                :variant="way === 'repository' ? 'primary' : 'bordered'"
                data-way-repository
                @click="way = 'repository'"
                >Clone a repository</Button
            >
            <template v-if="canPickFolders">
                <Button
                    :disabled="!canIssueLine"
                    :variant="way === 'folder' ? 'primary' : 'bordered'"
                    data-way-folder
                    @click="chooseFolder"
                    >Choose a folder</Button
                >
            </template>
            <Button
                :disabled="!canIssueLine"
                :variant="way === 'terminal' ? 'primary' : 'bordered'"
                data-way-terminal
                @click="way = 'terminal'"
                >Use the terminal</Button
            >
        </div>
        <template v-if="notice !== null">
            <p class="text-small text-muted-foreground" role="status" data-folder-notice>{{ notice }}</p>
        </template>
        <template v-if="way === 'repository'">
            <slot name="repository" />
        </template>
        <template v-if="way === 'folder'">
            <p class="text-small" data-picked-folder>
                Open a terminal in <b>{{ pickedFolder }}</b> and run this line.
                <Button size="small" variant="ghost" data-choose-another @click="chooseFolder">Choose another</Button>
            </p>
            <slot name="line" :clearNotice="clearNotice" />
        </template>
        <template v-if="way === 'terminal'">
            <p class="text-small">Open a terminal in the project's folder and run this line.</p>
            <slot name="line" :clearNotice="clearNotice" />
        </template>
    </div>
</template>
