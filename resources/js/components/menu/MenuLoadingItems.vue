<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";

/**
 * Five shimmering rows of a menu item's height, standing in for the items of a menu that is still being read.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();

const WIDTHS = ["w-3/5", "w-2/5", "w-1/2", "w-1/3", "w-2/5"];
</script>

<template>
    <div role="status" :aria-label="label" data-menu-loading>
        <template v-for="(width, index) in WIDTHS" :key="index">
            <div class="flex items-center gap-[9px] px-2 py-1.5" data-menu-loading-row>
                <SkeletonBar class="size-3.5 flex-none rounded-sm" />
                <span class="flex h-[18px] flex-1 items-center"><SkeletonBar :class="width" /></span>
            </div>
        </template>
    </div>
</template>
