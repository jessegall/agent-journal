<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";

/**
 * The lines that stand where a text is being read. They show after a moment, so a quick read shows none.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        label: string;
        count?: number;
    }>(),
    {
        count: 3,
    },
);

const WIDTHS = ["w-11/12", "w-3/4", "w-5/6", "w-2/3"];
</script>

<template>
    <div class="shown-late flex flex-col gap-3" role="status" :aria-label="label" data-skeleton-lines>
        <template v-for="line in count" :key="line">
            <SkeletonBar :class="WIDTHS[(line - 1) % WIDTHS.length]" />
        </template>
    </div>
</template>
