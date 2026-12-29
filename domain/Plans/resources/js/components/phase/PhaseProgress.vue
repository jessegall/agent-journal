<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import type { PhaseViewData } from "@generated/types/plans";
import PlanProgressBar from "../progress/PlanProgressBar.vue";
import PlanProgressLine from "../progress/PlanProgressLine.vue";

/**
 * A plan's progress as one bar split by phase, each part as wide as the phase has tasks and filled as far as they are
 * done, with its number under it. Under the bar stand the whole name and count of one phase: the one you point at, touch
 * or focus, and else the phase that runs.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    phases: readonly PhaseViewData[];
}>();

// ----------[ State ]----------

const pointedAt = ref<number | null>(null);
const chosen = ref<number | null>(null);

// ----------[ Computed ]----------

const shown = computed(() => {
    const asked = props.phases[pointedAt.value ?? chosen.value ?? -1];

    return asked ?? props.phases.find((phase) => phase.isCurrent) ?? props.phases[0];
});

// ----------[ Methods ]----------

function growOf(phase: PhaseViewData): string {
    return `${Math.max(phase.progress.total, 1)} 1 0`;
}
</script>

<template>
    <div class="flex flex-col gap-1.5" data-phase-progress>
        <div class="flex gap-1" @pointerleave="pointedAt = null">
            <template v-for="(phase, index) in phases" :key="phase.label">
                <BaseButton
                    class="flex min-w-0 flex-col gap-1.5 rounded-control py-1 focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:py-3"
                    :style="{ flex: growOf(phase) }"
                    :aria-label="phase.title"
                    :aria-pressed="phase === shown"
                    @pointerenter="pointedAt = index"
                    @focus="chosen = index"
                    @click="chosen = index"
                >
                    <PlanProgressBar
                        class="h-1.5"
                        :class="phase.isCurrent ? 'text-tone-work' : 'text-text-3'"
                        :label="phase.title"
                        :progress="phase.progress"
                    />
                    <span
                        class="w-full text-center text-small tabular-nums"
                        :class="phase === shown ? 'text-text' : 'text-text-3'"
                    >
                        {{ index + 1 }}
                    </span>
                </BaseButton>
            </template>
        </div>
        <template v-if="shown">
            <div class="flex flex-wrap items-baseline gap-x-2 text-small text-text-3" data-phase-shown>
                <span class="text-text">{{ shown.title }}</span>
                <PlanProgressLine :line="shown.progressLine" :progress="shown.progress" />
            </div>
        </template>
    </div>
</template>
