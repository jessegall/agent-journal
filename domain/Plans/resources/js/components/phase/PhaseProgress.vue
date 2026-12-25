<script setup lang="ts">
import type { PhaseViewData } from "@generated/types/plans";
import PlanProgressBar from "../progress/PlanProgressBar.vue";
import PlanProgressLine from "../progress/PlanProgressLine.vue";

/**
 * A plan's progress as one bar split by phase, each part as wide as the phase has tasks and filled as far as they are
 * done, with the phase's name and count under it.
 */

// ----------[ Setup ]----------

defineProps<{
    phases: readonly PhaseViewData[];
}>();

// ----------[ Methods ]----------

function growOf(phase: PhaseViewData): string {
    return `${Math.max(phase.progress.total, 1)} 1 0`;
}
</script>

<template>
    <div class="flex gap-1" data-phase-progress>
        <template v-for="phase in phases" :key="phase.label">
            <div class="flex min-w-0 flex-col gap-1.5" :style="{ flex: growOf(phase) }">
                <PlanProgressBar
                    class="h-1.5"
                    :class="phase.isCurrent ? 'text-tone-work' : 'text-text-3'"
                    :label="phase.title"
                    :progress="phase.progress"
                />
                <span class="truncate text-small text-text-3">{{ phase.title }}</span>
                <PlanProgressLine
                    class="text-small text-text-3"
                    :line="phase.progressLine"
                    :progress="phase.progress"
                />
            </div>
        </template>
    </div>
</template>
