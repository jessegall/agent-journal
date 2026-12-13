<script setup lang="ts">
/**
 * A page's title with an optional count, and its buttons at the right end.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    count?: number;
}>();
</script>

<template>
    <header class="flex h-13 flex-none items-center gap-2.5 border-b border-line px-4">
        <div class="min-w-0">
            <h1 class="truncate text-title font-semibold text-text">{{ title }}</h1>
            <slot name="detail" />
        </div>
        <template v-if="count !== undefined">
            <span class="text-field text-text-3 tabular-nums">{{ count }}</span>
        </template>
        <div class="ml-auto flex items-center gap-2">
            <slot name="actions" />
        </div>
    </header>
</template>
