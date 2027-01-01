<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";

/** Three rows that stand still where the found texts of a slow search will come. */

// ----------[ Setup ]----------

const WIDTHS = ["w-full", "w-4/5", "w-full"];
</script>

<template>
    <div class="flex flex-col gap-1" data-search-skeleton>
        <div v-for="(width, index) in WIDTHS" :key="index" class="flex gap-3 px-3 py-2">
            <span class="size-4.5 flex-none rounded-full bg-skel" aria-hidden="true" />
            <span class="flex min-w-0 flex-1 flex-col gap-2 pt-1">
                <SkeletonBar class="w-2/5" />
                <SkeletonBar :class="width" />
            </span>
        </div>
    </div>
</template>
