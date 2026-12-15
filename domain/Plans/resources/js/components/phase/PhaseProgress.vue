<script setup lang="ts">
import type { PhaseViewData } from "@generated/types/plans";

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
    return `${Math.max(phase.total, 1)} 1 0`;
}

function filledOf(phase: PhaseViewData): string {
    const fraction = phase.total === 0 ? 0 : phase.done / phase.total;

    return `${Math.round(fraction * 100)}%`;
}
</script>

<template>
    <div class="flex gap-1" data-phase-progress>
        <template v-for="phase in phases" :key="phase.label">
            <div class="flex min-w-0 flex-col gap-1.5" :style="{ flex: growOf(phase) }">
                <div class="h-1.5 overflow-hidden rounded-full bg-border-2">
                    <div
                        class="h-full rounded-full"
                        :class="phase.isCurrent ? 'bg-tone-work' : 'bg-text-3'"
                        :style="{ width: filledOf(phase) }"
                    />
                </div>
                <span class="truncate text-small text-text-3">{{ phase.title }} · {{ phase.progress }}</span>
            </div>
        </template>
    </div>
</template>
