<script setup lang="ts">
import type { ProjectExportListItemData } from "@shared/CoreTypes";
import FolderActions from "./FolderActions.vue";

/**
 * A linked folder that is no project yet, read beside the list: its name, its path and state, and its action.
 */
const props = defineProps<{ folder: ProjectExportListItemData }>();

</script>

<template>
    <article class="space-y-4 p-4" data-folder-reader>
        <h2 class="text-title font-semibold">{{ folder.name }}</h2>
        <FolderActions :folder="folder" />
    </article>
</template>
