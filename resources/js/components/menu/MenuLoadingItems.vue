<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";

/**
 * Three lines that stand in for the items of a menu that is still being read. They show after a moment, so a quick menu shows none.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();

const WIDTHS = ["w-3/5", "w-3/4", "w-[45%]"];
</script>

<template>
    <div class="shown-late" role="status" :aria-label="label" data-menu-loading>
        <template v-for="(width, index) in WIDTHS" :key="index">
            <div class="flex items-center gap-[9px] px-2 py-1.5" data-menu-loading-row>
                <SkeletonBar class="size-3.5 flex-none rounded-[3px]" />
                <span class="flex h-[18px] flex-1 items-center"><SkeletonBar :class="width" /></span>
            </div>
        </template>
    </div>
</template>
