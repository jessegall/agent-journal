<script setup lang="ts">
/**
 * A page's title with an optional count, the page's search after it and its buttons at the right end. Over a sidebar
 * the title takes the sidebar's width, so the search lines up with the content beside the sidebar.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    count?: number;
    overSidebar?: boolean;
}>();
</script>

<template>
    <header class="flex h-13 flex-none items-center gap-2.5 border-b border-line px-4">
        <div class="min-w-0" :class="{ 'w-71 flex-none': overSidebar }">
            <h1 class="truncate text-title font-semibold text-text">{{ title }}</h1>
            <slot name="detail" />
        </div>
        <template v-if="count !== undefined">
            <span class="text-field text-text-3 tabular-nums">{{ count }}</span>
        </template>
        <template v-if="$slots.search">
            <div class="flex min-w-0 flex-1 items-center pl-6" data-page-header-search>
                <slot name="search" />
            </div>
        </template>
        <div class="ml-auto flex items-center gap-2">
            <slot name="actions" />
        </div>
    </header>
</template>
