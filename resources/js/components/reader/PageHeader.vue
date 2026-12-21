<script setup lang="ts">
import PagesButton from "@components/layout/PagesButton.vue";
import PageBar from "@components/layout/PageBar.vue";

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
    <PageBar class="gap-2.5 pr-2 pl-4">
        <PagesButton />
        <div class="min-w-0" :class="{ '@2xl/page:w-71 @2xl/page:flex-none': overSidebar }">
            <h1 class="m-0 truncate text-body font-medium text-text">{{ title }}</h1>
        </div>
        <template v-if="count !== undefined">
            <span class="text-field text-text-3 tabular-nums">{{ count }}</span>
        </template>
        <template v-if="$slots.search">
            <div class="flex min-w-0 flex-1 items-center @2xl/page:pl-6" data-page-header-search>
                <slot name="search" />
            </div>
        </template>
        <div class="ml-auto flex items-center gap-2">
            <slot name="actions" />
        </div>
    </PageBar>
</template>
