<script setup lang="ts">
import { computed } from "vue";
import DotBadge from "@components/display/DotBadge.vue";
import Tooltip from "@components/display/Tooltip.vue";
import type { ListBadgeData } from "@/generated/types/core";

/**
 * The first badge of an item of a list and how many more it has, which all are named under the pointer.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    badges: ListBadgeData[];
}>();

// ----------[ Computed ]----------

const moreCount = computed(() => props.badges.length - 1);
const everyBadge = computed(() => props.badges.map(({ label }) => label).join(", "));
</script>

<template>
    <Tooltip :text="everyBadge" :disabled="moreCount === 0">
        <span class="ml-0.5 flex min-w-0 items-center gap-1" data-list-facts-badges>
            <DotBadge :label="badges[0].label" :colour="badges[0].colour" />
            <template v-if="moreCount > 0">
                <span
                    class="inline-flex h-4 items-center rounded-full border border-border-3 px-[5px] text-[10px] text-text-4"
                    data-list-facts-more
                >
                    +{{ moreCount }}
                </span>
                <span class="sr-only">{{ everyBadge }}</span>
            </template>
        </span>
    </Tooltip>
</template>
