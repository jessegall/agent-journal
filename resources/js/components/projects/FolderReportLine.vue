<script setup lang="ts">
import OneTimeCommand from "@components/display/OneTimeCommand.vue";

/**
 * The one command that adds a folder, with where to run it: the folder the browser chose, or the project's own.
 */
defineProps<{
    codeLine: string;
    expiresAt: string;
    folderName: string | null;
}>();
</script>

<template>
    <OneTimeCommand :code-line="codeLine" :expires-at="expiresAt" data-folder-report-line>
        <template v-if="folderName !== null">Run this in <b>{{ folderName }}</b>:</template>
        <template v-else>Run this in your project's folder:</template>
    </OneTimeCommand>
</template>
