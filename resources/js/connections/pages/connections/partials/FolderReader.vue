<script setup lang="ts">
import { computed } from "vue";
import type { ProjectExportRowData } from "@library/CoreTypes";
import FolderActions from "./FolderActions.vue";

/**
 * A linked folder that is no project yet, read beside the list: its name, its path and state, and its action.
 */
const props = defineProps<{ folder: ProjectExportRowData }>();

const name = computed(() => props.folder.machinePath.split(/[\\/]/).filter(Boolean).at(-1) ?? props.folder.id);
</script>

<template>
    <article class="space-y-4 p-4" data-folder-reader>
        <h2 class="text-title font-semibold">{{ name }}</h2>
        <FolderActions :folder="folder" />
    </article>
</template>
