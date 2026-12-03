<script setup lang="ts">
import OneTimeCommand from "@components/display/OneTimeCommand.vue";

/**
 * The one command that adds a folder, with where to run it: the folder the browser chose, or the one to add.
 */
defineProps<{
    codeLine: string;
    expiresAt: string;
    folderName: string | null;
}>();
</script>

<template>
    <OneTimeCommand :code-line="codeLine" :expires-at="expiresAt" data-folder-report-line>
        <template v-if="folderName !== null">
            Open a terminal in <b>{{ folderName }}</b>, on any machine, and run this command.
        </template>
        <template v-else>Open a terminal in the folder you want to add, on any machine, and run this command.</template>
    </OneTimeCommand>
</template>
