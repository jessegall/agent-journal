<script setup lang="ts">
import ChipButton from "./ChipButton.vue";
import type { PageFilter } from "./listPage";

/**
 * A list's filters under the header, as one row of pill chips at the header's own spacing.
 */
defineProps<{ filters: PageFilter[] }>();
</script>

<template>
    <div class="flex flex-none flex-wrap gap-2 border-b border-line px-4 py-2" data-page-filters>
        <template v-for="filter in filters" :key="filter.label">
            <ChipButton shape="pill" :pressed="filter.isCurrent" @click="filter.run()">{{ filter.label }}</ChipButton>
        </template>
    </div>
</template>
