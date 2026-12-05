<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";

defineProps<{
    count: number;
    label: string;
    columns: string;
    widths: readonly string[];
    wideColumns?: string;
    compactCount?: number;
}>();
</script>

<template>
    <div :aria-label="label" aria-busy="true" role="status" class="divide-y divide-line">
        <template v-for="entry in count" :key="entry">
            <div
                class="grid min-h-8 grid-cols-(--skeleton-columns) items-center gap-2 px-3 lg:grid-cols-(--skeleton-wide-columns)"
                :style="{ '--skeleton-columns': columns, '--skeleton-wide-columns': wideColumns ?? columns }"
            >
                <template v-for="(width, index) in widths" :key="index">
                    <SkeletonBar
                        :height="entry === 1 ? 'argument' : 'item'"
                        :width="width"
                        :class="{ 'hidden lg:block': compactCount !== undefined && index >= compactCount }"
                    />
                </template>
            </div>
        </template>
    </div>
</template>
