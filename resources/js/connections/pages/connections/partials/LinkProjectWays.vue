<script setup lang="ts">
import Button from "@library/Button";
import Icon from "@library/Icon";

/**
 * The ways to link a project, in one row: a GitHub repository, a folder the installation
 * already lists, or a folder's path entered here. Cloning from GitHub waits for its relay, so it is shown but off.
 */
defineProps<{ way: "folder" | "path" | null }>();
const emit = defineEmits<{ choose: [way: "folder" | "path"] }>();
</script>

<template>
    <div class="flex flex-col gap-2" data-link-project-ways>
        <p class="text-small text-text-3">From GitHub, or a folder on a computer.</p>
        <div class="flex flex-wrap gap-2" role="group" aria-label="How to link a project">
            <Button variant="bordered" disabled data-way-repository
                ><Icon name="github" :size="16" />Choose a GitHub repo</Button
            >
            <Button
                :variant="way === 'folder' ? 'primary' : 'bordered'"
                data-way-folder
                @click="emit('choose', 'folder')"
                ><Icon name="folder" :size="16" />Choose a folder</Button
            >
            <Button
                :variant="way === 'path' ? 'primary' : 'bordered'"
                data-way-path
                @click="emit('choose', 'path')"
                ><Icon name="term" :size="16" />Enter folder path</Button
            >
        </div>
        <p class="text-small text-text-3" data-way-repository-note>
            Choosing a GitHub repository comes back with the GitHub connection; for now, add a folder of this machine.
        </p>
    </div>
</template>
