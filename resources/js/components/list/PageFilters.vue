<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import ChipButton from "@components/button/ChipButton.vue";
import type { PageLinkData } from "@/generated/types/core";

/**
 * A list's filters under the header, as one row of pill chips at the header's own spacing; choosing one reads the list
 * again at its address, keeping the page's own state.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    filters: PageLinkData[];
    only?: string[];
}>();

// ----------[ Methods ]----------

function choose(filter: PageLinkData): void {
    router.get(filter.href, {}, { preserveState: true, preserveScroll: true, replace: true, only: props.only });
}
</script>

<template>
    <div class="flex flex-none flex-wrap gap-2 border-b border-line px-4 py-2" data-page-filters>
        <template v-for="filter in filters" :key="filter.label">
            <ChipButton shape="pill" :pressed="filter.isCurrent" @click="choose(filter)">
                {{ filter.label }}
                <template v-if="filter.count !== undefined">
                    <span class="text-text-3 tabular-nums" data-filter-count>{{ filter.count }}</span>
                </template>
            </ChipButton>
        </template>
    </div>
</template>
