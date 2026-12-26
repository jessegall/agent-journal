<script setup lang="ts">
import { computed, useId } from "vue";
import type { DriverMarkData } from "@generated/types/core";
import type { StartedAgentStateData } from "@generated/types/chat";
import { cube, markOnSide, middle, plate, shadow } from "./cubeShapes";
import { inkOf } from "./startedAgentInk";

/**
 * A child as a cube on its own plate, with the mark of its driver on its side: it breathes while it starts, nods
 * while it works, has a tick once it is done and is only an outline when it was broken off. A new one drops onto the
 * plate, with a ring of light.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    mark: DriverMarkData | null;
    status: StartedAgentStateData["status"] | null;
    isNew: boolean;
}>();

// ----------[ Composables ]----------

const maskId = useId();

// ----------[ Computed ]----------

const ink = computed(() => ({ "--ink": inkOf(props.mark) }));
</script>

<template>
    <svg
        class="started-agent-cube block h-auto overflow-visible"
        viewBox="0 0 120 86"
        aria-hidden="true"
        :style="ink"
        :data-status="status"
        :data-plain="mark?.hasBrandColours ? undefined : true"
        :data-new="isNew || undefined"
        data-started-agent-cube
    >
        <template v-for="face in plate" :key="face.look">
            <polygon :points="face.points" :data-plate="face.look" />
        </template>
        <ellipse data-glow :cx="middle.x" :cy="middle.y" rx="38" ry="22" />
        <ellipse data-ring :cx="middle.x" :cy="middle.y" rx="40" ry="23" />
        <polygon data-shadow :points="shadow" />
        <g data-fall>
            <g data-cube>
                <template v-for="face in cube" :key="face.look">
                    <polygon :points="face.points" :data-side="face.look" />
                </template>
                <template v-if="mark">
                    <mask :id="maskId" style="mask-type: alpha">
                        <image :href="mark.markUrl" width="16" height="16" />
                    </mask>
                    <rect data-mark width="16" height="16" :mask="`url(#${maskId})`" :transform="markOnSide" />
                </template>
            </g>
        </g>
        <g data-tick transform="translate(8 0)">
            <circle cx="86" cy="22" r="8" />
            <path d="M82.4 22.2l2.6 2.6 4.6-5" />
        </g>
    </svg>
</template>

<style>
.started-agent-cube {
    --line: color-mix(in srgb, var(--text) 34%, var(--bg));
}

.dark .started-agent-cube {
    --line: color-mix(in srgb, var(--text) 46%, var(--bg));
}

.started-agent-cube polygon {
    stroke: var(--line);
    stroke-width: 1;
    stroke-linejoin: round;
}

.started-agent-cube [data-plate="top"] {
    fill: var(--bg);
}

.started-agent-cube [data-plate="left"] {
    fill: color-mix(in srgb, var(--text) 8%, var(--bg));
}

.started-agent-cube [data-plate="right"] {
    fill: color-mix(in srgb, var(--text) 16%, var(--bg));
}

.started-agent-cube [data-shadow] {
    fill: color-mix(in srgb, #000 22%, transparent);
    stroke: none;
    transform-origin: 60px 51.6px;
}

.started-agent-cube [data-side] {
    stroke: color-mix(in srgb, var(--ink) 66%, #000);
}

.started-agent-cube [data-side="top"] {
    fill: color-mix(in srgb, var(--ink) 70%, #fff);
}

.started-agent-cube [data-side="left"] {
    fill: var(--ink);
}

.started-agent-cube [data-side="right"] {
    fill: color-mix(in srgb, var(--ink) 78%, #000);
}

.started-agent-cube [data-mark] {
    fill: #fff;
}

/* A grey cube is light in the dark theme, so its mark is dark there. */
.dark .started-agent-cube[data-plain] [data-mark] {
    fill: var(--bg);
}

.started-agent-cube [data-glow] {
    fill: var(--ink);
    opacity: 0.2;
    filter: blur(5px);
}

.started-agent-cube [data-ring] {
    fill: none;
    stroke: var(--ink);
    stroke-width: 2;
    opacity: 0;
    transform-origin: 60px 51.6px;
}

.started-agent-cube [data-tick] {
    opacity: 0;
    transition: opacity var(--duration-pop);
}

.started-agent-cube [data-tick] circle {
    fill: var(--tone-good);
    stroke: var(--bg);
    stroke-width: 2;
}

.started-agent-cube [data-tick] path {
    fill: none;
    stroke: var(--bg);
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.started-agent-cube[data-status="finished"] [data-tick] {
    opacity: 1;
}

.started-agent-cube[data-status="finished"] [data-glow] {
    opacity: 0.13;
}

.started-agent-cube[data-status="interrupted"] :is([data-glow], [data-shadow]) {
    opacity: 0;
}

.started-agent-cube[data-status="interrupted"] [data-side] {
    fill: none;
    stroke: var(--line);
    stroke-dasharray: 3 3;
}

.started-agent-cube[data-status="interrupted"] [data-mark] {
    fill: var(--line);
}

.started-agent-cube:is([data-status="starting"], [data-status="waiting"]) [data-cube] {
    animation: started-agent-breathe 1.8s ease-in-out 0.8s infinite;
}

.started-agent-cube[data-status="running"] [data-cube] {
    animation: started-agent-nod 2.6s ease-in-out 1.2s infinite;
}

.started-agent-cube[data-new] [data-fall] {
    animation: started-agent-fall 460ms cubic-bezier(0.3, 0, 0.5, 1) var(--wait, 0ms) both;
}

.started-agent-cube[data-new] [data-shadow] {
    animation: started-agent-shadow 460ms ease-in var(--wait, 0ms) both;
}

.started-agent-cube[data-new] [data-ring] {
    animation: started-agent-ring 900ms ease-out calc(380ms + var(--wait, 0ms));
}

@keyframes started-agent-fall {
    0% {
        opacity: 0;
        transform: translateY(-46px);
    }

    35% {
        opacity: 1;
    }

    78%,
    100% {
        transform: translateY(0);
    }

    89% {
        transform: translateY(-4px);
    }
}

@keyframes started-agent-shadow {
    from {
        opacity: 0;
        transform: scale(0.4);
    }
}

@keyframes started-agent-ring {
    0% {
        opacity: 0.9;
        transform: scale(0.45);
    }

    100% {
        opacity: 0;
        transform: scale(1.35);
    }
}

@keyframes started-agent-nod {
    0%,
    55%,
    100% {
        transform: translateY(0);
    }

    28% {
        transform: translateY(-4px);
    }
}

@keyframes started-agent-breathe {
    50% {
        opacity: 0.72;
    }
}

@media (prefers-reduced-motion: reduce) {
    .started-agent-cube * {
        animation: none !important;
        transition: none !important;
    }
}
</style>
