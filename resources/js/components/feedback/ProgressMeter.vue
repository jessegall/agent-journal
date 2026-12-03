<script setup lang="ts">
import Meter from "@components/display/Meter.vue";

/**
 * How far some work is, shared by the dock's cards and the pages: done against a known total as a named bar and its
 * words, such as 3 of 8, or with no total only its label, and no invented percentage.
 */
defineProps<{ label: string; completed?: number; total?: number; text?: string }>();
</script>

<template>
    <template v-if="completed !== undefined && total !== undefined && total > 0">
        <div class="flex items-center gap-2 text-small text-text-3">
            <Meter
                progress
                :label="label"
                :value="completed"
                :max="total"
                :value-text="text ?? `${completed} of ${total}`"
                :width="96"
            />
            <span>{{ text ?? `${completed} of ${total}` }}</span>
        </div>
    </template>
    <template v-else>
        <span role="status" class="text-small text-text-3">{{ label }}</span>
    </template>
</template>
