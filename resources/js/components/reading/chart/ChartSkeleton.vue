<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";

/**
 * The grey frame of a chart that is still being written, about as high as the chart will be.
 */

// ----------[ Setup ]----------

defineProps<{
    plots: number;
    isApart: boolean;
}>();
</script>

<template>
    <div data-chart-skeleton>
        <template v-for="plot in isApart ? plots : 1" :key="plot">
            <div class="pt-1.75 last:pb-5 [&+&]:mt-3.5">
                <SkeletonBar class="w-37" />
                <p
                    class="mt-3.75 mb-0 border-y border-line bg-[linear-gradient(var(--line),var(--line))] bg-size-[100%_1px] bg-center bg-no-repeat"
                    :class="isApart ? 'h-18 @max-[480px]:h-15' : 'h-46 @max-[480px]:h-42'"
                />
            </div>
        </template>
    </div>
</template>
