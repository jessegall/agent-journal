<script setup lang="ts">
import { computed } from "vue";
import type { PlanProgressData } from "@generated/types/plans";

/**
 * The work already done and the work in testing, shown as successive segments of one bar.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    progress: PlanProgressData;
}>();

// ----------[ Computed ]----------

const reached = computed(() => props.progress.done + props.progress.testing);
const donePercent = computed(() => percent(props.progress.done));
const testingPercent = computed(() => percent(reached.value) - donePercent.value);

const spoken = computed(() => props.progress.testing
    ? [props.progress.doneLine, props.progress.testingLine].join(", ")
    : props.progress.doneLine,
);

// ----------[ Methods ]----------

function percent(count: number): number {
    return props.progress.total ? Math.round((count / props.progress.total) * 100) : 0;
}
</script>

<template>
    <span
        class="flex w-full overflow-hidden rounded-full bg-bar-track"
        :role="progress.total ? 'meter' : undefined"
        :aria-label="progress.total ? label : undefined"
        :aria-valuenow="progress.total ? reached : undefined"
        :aria-valuetext="progress.total ? spoken : undefined"
        :aria-valuemin="progress.total ? 0 : undefined"
        :aria-valuemax="progress.total || undefined"
        data-plan-progress-bar
    >
        <span
            class="h-full flex-none bg-current transition-[width] duration-(--duration-pop) ease-journal motion-reduce:transition-none"
            :style="{ width: `${donePercent}%` }"
            data-plan-progress-done
        />
        <span
            class="h-full flex-none bg-current opacity-45 transition-[width] duration-(--duration-pop) ease-journal motion-reduce:transition-none"
            :style="{ width: `${testingPercent}%` }"
            data-plan-progress-testing
        />
    </span>
</template>
