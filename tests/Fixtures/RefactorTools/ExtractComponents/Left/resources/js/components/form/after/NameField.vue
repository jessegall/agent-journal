<script setup lang="ts">
/**
 * A name with its count below, and the four buttons of a name.
 */
defineProps<{ name: string; count: number }>();
</script>

<template>
    <div>
        <div class="flex items-center gap-2 rounded-field border border-line p-2">
            <span class="truncate text-small text-text-3">{{ name }}</span>
        </div>
        <div class="path-folders flex items-center gap-4 border-t border-line">
            <b class="text-badge font-medium">{{ count }}</b>
            <i class="text-text-3">letters</i>
        </div>
        <ul class="grid grid-cols-2 gap-1"><slot name="start" /></ul>
        <ul class="grid grid-cols-2 gap-1"><slot name="end" /></ul>
    </div>
</template>
