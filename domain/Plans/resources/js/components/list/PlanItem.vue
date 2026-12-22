<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import type { PlanListItemData } from "@generated/types/plans";
import PlanProgressBar from "../progress/PlanProgressBar.vue";
import PlanProgressLine from "../progress/PlanProgressLine.vue";

/**
 * The plan's list item with the two portions of its progress.
 */

// ----------[ Setup ]----------

defineProps<{
    item: PlanListItemData;
}>();
</script>

<template>
    <ListPageItem :item="item">
        <template #subline>
            <span class="flex min-w-0 flex-col gap-1">
                <PlanProgressLine :line="item.line" :progress="item.progress" />
                <PlanProgressBar
                    v-if="item.progress.total"
                    class="h-1 text-text-2"
                    :label="item.label"
                    :progress="item.progress"
                />
            </span>
        </template>
    </ListPageItem>
</template>
