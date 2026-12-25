<script setup lang="ts">
import { computed, useId, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import DiagramStepBox from "@components/reading/DiagramStepBox.vue";
import { flowDiagramOf, type DiagramArrow, type DiagramStep } from "@components/reading/flowDiagram";
import { translate } from "@shared/translate";

/**
 * A diagram of steps with arrows between them, drawn from its lines of text. One that is wider than the page scrolls
 * sideways, and it can be seen on the whole screen.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: string;
}>();

const BOX = { width: 135, height: 60 };
const PITCH = { column: 195, row: 116 };
const ARROW_GAP = 3;

// ----------[ State ]----------

const frame = useTemplateRef<HTMLElement>("frame");
const HEAD = useId();

// ----------[ Computed ]----------

const diagram = computed(() => flowDiagramOf(props.text));

const size = computed(() => ({
    width: Math.max(...diagram.value.steps.map(({ column }) => column)) * PITCH.column + BOX.width,
    height: Math.max(...diagram.value.steps.map(({ row }) => row)) * PITCH.row + BOX.height,
}));

const lines = computed(() => diagram.value.arrows.map(lineOf));

// ----------[ Methods ]----------

function cornerOf({ column, row }: DiagramStep): { left: number; top: number } {
    return { left: column * PITCH.column, top: row * PITCH.row };
}

/** The arrow from the right side when it goes to the right, and else from the bottom or the top. */
function lineOf({ from, to, label }: DiagramArrow) {
    const start = cornerOf(from);
    const end = cornerOf(to);
    const middle = BOX.height / 2;
    const half = BOX.width / 2;

    if (to.column > from.column) {
        const x = start.left + BOX.width;
        const y = start.top + middle;

        return {
            path: `M${x} ${y}H${end.left - ARROW_GAP - (y === end.top + middle ? 0 : 20)}V${end.top + middle}H${end.left - ARROW_GAP}`,
            label,
            x: (x + end.left) / 2,
            y: y - 8,
            anchor: "middle",
        };
    }

    const isDown = end.top > start.top || to.column === from.column;
    const x = start.left + half;
    const y = start.top + (isDown ? BOX.height : 0);
    const targetY = end.top + (isDown ? -ARROW_GAP : BOX.height + ARROW_GAP);

    return {
        path: `M${x} ${y}V${(y + targetY) / 2}H${end.left + half}V${targetY}`,
        label,
        x: x + 10,
        y: y + 32,
        anchor: "start",
    };
}

function placeOf(step: DiagramStep): Record<string, string> {
    const { left, top } = cornerOf(step);

    return { left: `${left}px`, top: `${top}px`, width: `${BOX.width}px`, height: `${BOX.height}px` };
}

function showLarge(): void {
    if (document.fullscreenElement) void document.exitFullscreen();
    else void frame.value?.requestFullscreen();
}
</script>

<template>
    <figure
        ref="frame"
        class="relative m-0 bg-bg fullscreen:grid fullscreen:place-items-center"
        :aria-label="text"
        data-flow-diagram
    >
        <div class="absolute -top-8 right-0 flex in-[:fullscreen]:top-4 in-[:fullscreen]:right-4" data-diagram-large>
            <IconButton icon="wide" :label="translate('core.frontend.reading.whole_screen')" @click="showLarge" />
        </div>
        <div class="max-w-full overflow-x-auto pb-0.5 max-[760px]:-mr-4 max-[760px]:max-w-none">
            <div class="relative" :style="{ width: `${size.width}px`, height: `${size.height}px` }">
                <svg class="absolute inset-0 size-full overflow-visible" aria-hidden="true">
                    <defs>
                        <marker
                            :id="HEAD"
                            viewBox="0 0 6 6"
                            refX="5"
                            refY="3"
                            markerWidth="6"
                            markerHeight="6"
                            orient="auto"
                        >
                            <path d="M0 0L6 3L0 6z" class="fill-text-3" />
                        </marker>
                    </defs>
                    <template v-for="line in lines" :key="line.path">
                        <path :d="line.path" class="fill-none stroke-text-3" :marker-end="`url(#${HEAD})`" />
                        <text :x="line.x" :y="line.y" :text-anchor="line.anchor" class="fill-text-2 text-small">
                            {{ line.label }}
                        </text>
                    </template>
                </svg>
                <template v-for="step in diagram.steps" :key="step.name">
                    <DiagramStepBox :step="step" :style="placeOf(step)" />
                </template>
            </div>
        </div>
    </figure>
</template>
