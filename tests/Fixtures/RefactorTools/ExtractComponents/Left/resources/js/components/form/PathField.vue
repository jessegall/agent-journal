<script setup lang="ts">
import { useTemplateRef } from "vue";

/**
 * A folder typed in or chosen, with its parts in a line below.
 */
defineProps<{ path: string; folders: string[] }>();
const box = useTemplateRef<HTMLElement>("box");
defineExpose({ box });
</script>

<template>
    <div>
        <div ref="box" class="flex items-center gap-2 rounded-field border border-line p-2">
            <span class="truncate text-small text-text-3">{{ path }}</span>
        </div>
        <div class="path-folders flex items-center gap-4 border-t border-line">
            <b class="text-badge font-medium">{{ folders.length }}</b>
            <i class="text-text-3">folders</i>
        </div>
    </div>
</template>

<style scoped>
.path-folders {
    scrollbar-width: none;
}
</style>
