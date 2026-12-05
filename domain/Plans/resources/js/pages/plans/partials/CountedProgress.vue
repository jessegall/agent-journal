<script setup lang="ts">
import Meter from "@components/display/Meter.vue";

/**
 * A counted progress: a bar labelled Tasks finished, named for whose progress it is, filled by the
 * finished share of the total, and the caller's words for the counts beside it, which are also the bar's spoken
 * value. With no total there is no bar and no percentage, only the words.
 */
defineProps<{
    owner: string;
    finished: number;
    total: number;
    text: string;
}>();

</script>

<template>
    <div class="flex flex-col gap-1">
        <template v-if="total > 0">
            <Meter
                progress
                tone="brand"
                width="full"
                :label="`Tasks finished, ${owner}`"
                :max="total"
                :value="finished"
                :value-text="text"
            />
        </template>
        <span class="text-small text-text-3 tabular-nums">{{ text }}</span>
    </div>
</template>
