<script setup lang="ts">
import PagerStep from "@components/list/PagerStep.vue";
import type { ListPagePagerData } from "@generated/types/core";

/**
 * The pager under a paged list: the way to the first, previous, next and last page around the page it is on; a list of
 * one page has none. A list names the props a step reads again in `only`.
 */

// ----------[ Setup ]----------

defineProps<ListPagePagerData & { only?: string[] }>();
</script>

<template>
    <template v-if="lastPage > 1">
        <nav class="flex items-center gap-3 px-4 py-3 text-small" aria-label="Pages" data-list-pager>
            <PagerStep :href="first_page_url ?? undefined" :only="only">First</PagerStep>
            <PagerStep :href="prev_page_url ?? undefined" :only="only">Previous</PagerStep>
            <span class="text-text-3" data-list-pager-position>Page {{ page }} of {{ lastPage }}</span>
            <PagerStep :href="next_page_url ?? undefined" :only="only">Next</PagerStep>
            <PagerStep :href="last_page_url ?? undefined" :only="only">Last</PagerStep>
        </nav>
    </template>
</template>
