<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import ReviewedActionItem from "./ReviewedActionItem.vue";
import { useActionTicks } from "./useActionTicks";
import type { ActionChoiceData, ReviewedActionListData } from "@generated/types/integrations";

/**
 * The actions of a service with a tick each. All and None count for every action, also those that are not shown, so a
 * tick is kept as an exception to them.
 */

// ----------[ Setup ]----------

defineProps<{
    listing: ReviewedActionListData | undefined;
    isSearching: boolean;
    allLabel: string;
    noneLabel: string;
}>();

const chosen = defineModel<ActionChoiceData>({ required: true });

// ----------[ Composables ]----------

const { isTicked, tick } = useActionTicks(chosen);

// ----------[ Methods ]----------

function tickEvery(isAll: boolean): void {
    chosen.value = { isAll, except: [] };
}
</script>

<template>
    <div class="flex flex-col gap-2" :aria-busy="isSearching" data-reviewed-actions>
        <div class="flex items-center gap-1">
            <span class="mr-auto text-small text-text-3">{{ listing?.line }}</span>
            <GhostButton data-tick-all @click="tickEvery(true)">{{ allLabel }}</GhostButton>
            <GhostButton data-tick-none @click="tickEvery(false)">{{ noneLabel }}</GhostButton>
        </div>
        <template v-if="listing">
            <ul
                class="m-0 flex max-h-72 list-none flex-col divide-y divide-border overflow-y-auto rounded-card border border-border p-0"
            >
                <template v-for="action in listing.items" :key="action.key">
                    <ReviewedActionItem :action="action" :is-ticked="isTicked(action.key)" @tick="tick(action.key)" />
                </template>
            </ul>
        </template>
        <template v-else>
            <SkeletonBar />
        </template>
    </div>
</template>
