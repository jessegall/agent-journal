<script setup lang="ts">
/**
 * One limit of an automation: its name at the start of the line and its value at the end.
 */

// ----------[ Setup ]----------

defineProps<{
    term: string;
}>();
</script>

<template>
    <div
        class="flex min-h-9.5 flex-wrap items-center justify-end gap-x-2 text-field not-first:border-t not-first:border-line pointer-coarse:min-h-11.5 pointer-coarse:text-empty"
        data-limit-row
    >
        <span class="ml-3.5 flex-1 text-text-2">{{ term }}</span>
        <slot />
    </div>
</template>
