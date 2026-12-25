<script setup lang="ts">
import { computed, ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import DiagramDrawing from "@components/reading/DiagramDrawing.vue";
import { planOf } from "@components/reading/diagramPlan";
import DiagramWindow from "@components/reading/DiagramWindow.vue";
import type { DiagramArrow, FlowDiagram } from "@components/reading/flowDiagram";
import { translate } from "@shared/translate";

/**
 * A diagram of steps with arrows between them. One that is larger than its place scrolls there, and it can be seen on the
 * whole screen. A screen reader gets its arrows as a list of sentences.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    diagram: FlowDiagram;
}>();

// ----------[ State ]----------

const isLarge = ref(false);

// ----------[ Computed ]----------

const plan = computed(() => planOf(props.diagram));

/** The steps no arrow goes to or comes from. */
const looseSteps = computed(() => {
    const joined = new Set(props.diagram.arrows.flatMap(({ from, to }) => [from, to]));

    return props.diagram.steps.filter((step) => !joined.has(step));
});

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
        <div class="max-h-[70dvh] max-w-full overflow-auto pb-0.5 max-[760px]:-mr-4 max-[760px]:max-w-none">
            <DiagramDrawing :plan="plan" aria-hidden="true" />
        </div>
        <DiagramWindow :plan="plan" :is-open="isLarge" @close="isLarge = false" />
    </figure>
</template>
