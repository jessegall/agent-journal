<script setup lang="ts">
import PagerStep from "@components/list/PagerStep.vue";

/**
 * The pager under a paged list: the way to the first, previous, next and last page around the page it is on; a list of
 * one page has none.
 */
const props = withDefaults(defineProps<{ page: number; lastPage: number; parameter?: string }>(), {
    parameter: "page",
});

function hrefOf(page: number): string {
    const url = new URL(window.location.href);
    url.searchParams.set(props.parameter, String(page));

    return `${url.pathname}${url.search}`;
}

const steps = [
    { label: "First", page: () => 1, isOpen: () => props.page > 1 },
    { label: "Previous", page: () => props.page - 1, isOpen: () => props.page > 1 },
] as const;
const forward = [
    { label: "Next", page: () => props.page + 1, isOpen: () => props.page < props.lastPage },
    { label: "Last", page: () => props.lastPage, isOpen: () => props.page < props.lastPage },
] as const;
</script>

<template>
    <template v-if="lastPage > 1">
        <nav class="flex items-center gap-3 px-4 py-3 text-small" aria-label="Pages" data-list-pager>
            <template v-for="step in steps" :key="step.label">
                <PagerStep :href="step.isOpen() ? hrefOf(step.page()) : undefined">{{ step.label }}</PagerStep>
            </template>
            <span class="text-text-3" data-list-pager-position>Page {{ page }} of {{ lastPage }}</span>
            <template v-for="step in forward" :key="step.label">
                <PagerStep :href="step.isOpen() ? hrefOf(step.page()) : undefined">{{ step.label }}</PagerStep>
            </template>
        </nav>
    </template>
</template>
