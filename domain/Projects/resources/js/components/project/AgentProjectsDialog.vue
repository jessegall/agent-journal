<script setup lang="ts">
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import type { AgentProjectsData } from "@generated/types/projects";

/**
 * The projects of an agent: those it has, each with Remove, and then every other project with Add.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: AgentProjectsData;
}>();
</script>

<template>
    <OpenedDialog body-height="short" :title="content?.title" :close-label="content?.closeLabel" data-agent-projects>
        <template v-if="content">
            <p class="m-0 px-4 pt-4 text-small text-text-2">{{ content.line }}</p>
            <ReaderLines class="px-4 py-4" :lines="content.projects" />
        </template>
    </OpenedDialog>
</template>
