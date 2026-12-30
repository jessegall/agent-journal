<script setup lang="ts">
import type { DiagramPlan, StepPlace } from "@components/reading/diagramPlan";
import DiagramStepBox from "@components/reading/DiagramStepBox.vue";

/**
 * The boxes and arrows of a diagram at their own size.
 */

// ----------[ Setup ]----------

defineProps<{
    plan: DiagramPlan;
}>();

// ----------[ Methods ]----------

function styleOf({ left, top, width, height }: StepPlace): Record<string, string> {
    return { left: `${left}px`, top: `${top}px`, width: `${width}px`, height: `${height}px` };
}
</script>

<template>
    <div class="relative" :style="{ width: `${plan.width}px`, height: `${plan.height}px` }" data-diagram-drawing>
        <svg class="absolute inset-0 size-full overflow-visible">
            <template v-for="line in plan.lines" :key="line.key">
                <path :d="line.path" class="fill-none stroke-text-3" data-diagram-arrow />
                <template v-if="line.head"><path :d="line.head" class="fill-text-3" /></template>
            </template>
            <template v-for="line in plan.lines" :key="line.key">
                <template v-if="line.label">
                    <text
                        :x="line.labelAt.x"
                        :y="line.labelAt.y"
                        :text-anchor="line.labelAt.anchor"
                        class="fill-text-2 stroke-bg stroke-4 text-small [paint-order:stroke]"
                    >
                        {{ line.label }}
                    </text>
                </template>
            </template>
        </svg>
        <template v-for="place in plan.places" :key="place.step.key">
            <DiagramStepBox :step="place.step" :style="styleOf(place)" />
        </template>
    </div>
</template>
