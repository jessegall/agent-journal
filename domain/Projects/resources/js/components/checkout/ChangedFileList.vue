<script setup lang="ts">
/**
 * The paths of the files an agent changed, one per line.
 */

// ----------[ Setup ]----------

defineProps<{
    files: readonly string[];
}>();
</script>

<template>
    <ul class="space-y-1 font-mono text-small text-text" data-changed-files>
        <template v-for="file in files" :key="file">
            <li v-text="file" />
        </template>
    </ul>
</template>
