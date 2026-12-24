<script setup lang="ts">
import { computed } from "vue";
import StartDrawingFaces from "./StartDrawingFaces.vue";
import {
    agentBlock,
    agentShadow,
    backEdges,
    floor,
    frontEdges,
    papers,
    programs,
    ribs,
    walls,
    words,
} from "./drawingShapes";
import type { StartStepStatus } from "@generated/types/agents";
import type { AgentStartData } from "@generated/types/chat";

/**
 * The container of an agent as a small line drawing that its start builds: papers for the project, blocks for its
 * programs, walls for the container, and the agent that comes in. What runs now moves, what is still to come is not
 * there, and what failed is dashed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    start: AgentStartData;
}>();

// ----------[ Computed ]----------

const agentColour = computed(() => (props.start.mark.hasBrandColours ? "var(--mark-claude)" : "var(--text-3)"));

// ----------[ Methods ]----------

function statusOf(key: string): StartStepStatus {
    return props.start.steps.find((step) => step.key === key)?.status ?? "done";
}
</script>

<template>
    <svg
        class="start-drawing block h-auto w-full overflow-visible"
        viewBox="0 0 176 142"
        aria-hidden="true"
        :style="{ '--agent': agentColour }"
    >
        <g><StartDrawingFaces :faces="floor" /></g>
        <g data-part="container" :data-status="statusOf('container')">
            <StartDrawingFaces :faces="walls" />
            <path :d="ribs" data-ribs />
            <path :d="backEdges" />
        </g>
        <g data-part="project" :data-status="statusOf('project')">
            <template v-for="(paper, place) in papers" :key="place">
                <g data-piece :style="{ '--place': place }">
                    <StartDrawingFaces :faces="paper" />
                    <template v-if="place === papers.length - 1">
                        <path :d="words" />
                    </template>
                </g>
            </template>
        </g>
        <g data-part="image" :data-status="statusOf('image')">
            <template v-for="(program, place) in programs" :key="place">
                <g data-piece :style="{ '--place': place }">
                    <StartDrawingFaces :faces="program" />
                </g>
            </template>
        </g>
        <g data-part="driver" :data-status="statusOf('driver')">
            <polygon :points="agentShadow" data-face="shadow" />
            <g data-agent :data-status="statusOf('prompt')"><StartDrawingFaces :faces="agentBlock" /></g>
        </g>
        <g data-part="container" :data-status="statusOf('container')"><path :d="frontEdges" /></g>
    </svg>
</template>

<style>
.start-drawing {
    --edge: color-mix(in srgb, var(--text) 34%, var(--bg));
}

.dark .start-drawing {
    --edge: color-mix(in srgb, var(--text) 46%, var(--bg));
}

.start-drawing polygon,
.start-drawing path {
    stroke: var(--edge);
    stroke-width: 1;
    stroke-linecap: round;
    stroke-linejoin: round;
    vector-effect: non-scaling-stroke;
}

.start-drawing path {
    fill: none;
    stroke-width: 1.2;
}

.start-drawing [data-ribs] {
    stroke: color-mix(in srgb, var(--text) 13%, transparent);
}

.start-drawing [data-face="top"] {
    fill: var(--bg);
}

.start-drawing [data-face="left"] {
    fill: color-mix(in srgb, var(--text) 7%, var(--bg));
}

.start-drawing [data-face="right"] {
    fill: color-mix(in srgb, var(--text) 15%, var(--bg));
}

.start-drawing [data-face="wall"] {
    fill: color-mix(in srgb, var(--text) 6%, transparent);
    stroke: none;
}

.start-drawing [data-face="wall-side"] {
    fill: color-mix(in srgb, var(--text) 10%, transparent);
    stroke: none;
}

.start-drawing [data-face="shadow"] {
    fill: color-mix(in srgb, var(--text) 12%, transparent);
    stroke: none;
}

.start-drawing [data-agent] polygon {
    stroke: color-mix(in srgb, var(--agent) 70%, #000);
}

.start-drawing [data-agent] [data-face="top"] {
    fill: color-mix(in srgb, var(--agent) 78%, #fff);
}

.start-drawing [data-agent] [data-face="left"] {
    fill: var(--agent);
}

.start-drawing [data-agent] [data-face="right"] {
    fill: color-mix(in srgb, var(--agent) 82%, #000);
}

.start-drawing [data-part] {
    transition: opacity var(--duration-pop);
}

.start-drawing [data-part][data-status="waiting"] {
    opacity: 0;
}

.start-drawing [data-status="failed"] {
    opacity: 0.75;
}

.start-drawing [data-part][data-status="failed"] :is(polygon, path) {
    fill: none;
    stroke: var(--danger);
    stroke-dasharray: 3 3;
}

.start-drawing [data-status="running"] > [data-piece] {
    animation: start-lift 2.4s ease-in-out calc(var(--place) * 180ms) infinite;
}

.start-drawing :is([data-part="container"], [data-part="driver"])[data-status="running"] {
    animation: start-breathe 2.4s ease-in-out infinite;
}

.start-drawing [data-agent][data-status="running"] {
    animation: start-nod 2.4s ease-in-out infinite;
}

@keyframes start-lift {
    50% {
        transform: translateY(-5px);
    }
}

@keyframes start-breathe {
    50% {
        opacity: 0.45;
    }
}

@keyframes start-nod {
    0%,
    60%,
    100% {
        transform: translateY(0);
    }

    30% {
        transform: translateY(-3px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .start-drawing * {
        animation: none !important;
        transition: none !important;
    }
}
</style>
