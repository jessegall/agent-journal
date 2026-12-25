<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import DiagramDrawing from "@components/reading/DiagramDrawing.vue";
import { planOf } from "@components/reading/diagramPlan";
import DiagramWindow from "@components/reading/DiagramWindow.vue";
import type { DiagramArrow, FlowDiagram } from "@components/reading/flowDiagram";
import { translate } from "@shared/translate";

/**
 * A diagram of steps with arrows between them. One that is a little wider than its place is drawn smaller, a larger one
 * scrolls there, and each can be seen on the whole screen. A screen reader gets its arrows as a list of sentences.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    diagram: FlowDiagram;
}>();

/** The smallest a diagram is drawn to fit, so that its words can still be read. */
const SMALLEST_SCALE = 0.85;

// ----------[ State ]----------

const place = useTemplateRef<HTMLElement>("place");
const width = ref(0);
const isLarge = ref(false);
let observer: ResizeObserver | undefined;

// ----------[ Computed ]----------

const plan = computed(() => planOf(props.diagram));

const scale = computed(() => {
    const fitting = width.value / plan.value.width;

    return fitting < SMALLEST_SCALE ? 1 : Math.min(1, fitting);
});

/** The steps no arrow goes to or comes from. */
const looseSteps = computed(() => {
    const joined = new Set(props.diagram.arrows.flatMap(({ from, to }) => [from, to]));

    return props.diagram.steps.filter((step) => !joined.has(step));
});

// ----------[ Lifecycle ]----------

onMounted(() => {
    observer = new ResizeObserver(([{ contentRect }]) => (width.value = contentRect.width));
    observer.observe(place.value!);
});

onBeforeUnmount(() => observer?.disconnect());

// ----------[ Methods ]----------

function sentenceOf({ from, to, label }: DiagramArrow): string {
    const names = { from: from.name, to: to.name };

    return label === ""
        ? translate("core.frontend.reading.diagram_arrow", names)
        : translate("core.frontend.reading.diagram_arrow_named", { ...names, label });
}
</script>

<template>
    <figure class="relative m-0" :aria-label="translate('core.frontend.reading.diagram')" data-flow-diagram>
        <ul class="sr-only" data-diagram-words>
            <template v-for="arrow in diagram.arrows" :key="`${arrow.from.key} ${arrow.to.key}`">
                <li>{{ sentenceOf(arrow) }}</li>
            </template>
            <template v-for="step in looseSteps" :key="step.key">
                <li>{{ step.name }}</li>
            </template>
        </ul>
        <div class="absolute -top-8 right-0 flex" data-diagram-large>
            <IconButton icon="wide" :label="translate('core.frontend.reading.whole_screen')" @click="isLarge = true" />
        </div>
        <div ref="place" class="max-h-[70dvh] max-w-full overflow-auto pb-0.5 max-[760px]:-mr-4 max-[760px]:max-w-none">
            <DiagramDrawing :plan="plan" :style="{ zoom: scale }" aria-hidden="true" />
        </div>
        <DiagramWindow :plan="plan" :is-open="isLarge" @close="isLarge = false" />
    </figure>
</template>
