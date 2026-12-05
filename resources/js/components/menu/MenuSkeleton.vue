<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";

/**
 * A menu's items while they are read: shimmering lines the size of menu items, each an icon and a label of its own
 * length, so the menu keeps its shape until the real items take their place.
 */
withDefaults(defineProps<{ count?: number; label?: string }>(), { count: 3, label: "Loading" });

const WIDTHS = ["68%", "84%", "56%", "76%"];
</script>

<template>
    <div role="status" aria-busy="true" :aria-label="label" class="flex flex-col" data-menu-skeleton>
        <template v-for="line in count" :key="line">
            <div class="flex items-center gap-[9px] px-2 py-[9px]">
                <SkeletonBar height="icon" />
                <SkeletonBar height="item" :width="WIDTHS[(line - 1) % WIDTHS.length]" />
            </div>
        </template>
    </div>
</template>
