<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import SharedLine from "@components/text/SharedLine.vue";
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
                <SharedLine :shared-with="item.sharedWith" :has-menu="item.contextMenu !== null">
                    <PlanProgressLine :line="item.line" :progress="item.progress" />
                </SharedLine>
                <template v-if="item.progress.total">
                    <PlanProgressBar class="h-1 text-text-2" :label="item.label" :progress="item.progress" />
                </template>
            </span>
        </template>
    </ListPageItem>
</template>
