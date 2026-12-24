<script setup lang="ts">
import { computed, useId } from "vue";
import type { DriverMarkData } from "@generated/types/core";
import type { SubagentStateData } from "@generated/types/chat";
import { cube, markOnSide, middle, plate, shadow } from "./cubeShapes";
import { inkOf } from "./subagentInk";

/**
 * A subagent as a cube on its own plate, with the mark of its driver on its side: it breathes while it starts, nods
 * while it works, has a tick once it is done and is only an outline when it was broken off. A new one drops onto the
 * plate, with a ring of light.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    mark: DriverMarkData | null;
    status: SubagentStateData["status"] | null;
    isNew: boolean;
}>();

// ----------[ Composables ]----------

const maskId = useId();

// ----------[ Computed ]----------

const ink = computed(() => ({ "--ink": inkOf(props.mark) }));
</script>

<template>
    <svg
        class="subagent-cube block h-auto overflow-visible"
        viewBox="0 0 120 86"
        aria-hidden="true"
        :style="ink"
        :data-status="status"
        :data-plain="mark?.hasBrandColours ? undefined : true"
        :data-new="isNew || undefined"
        data-subagent-cube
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
.subagent-cube {
    --line: color-mix(in srgb, var(--text) 34%, var(--bg));
}

.dark .subagent-cube {
    --line: color-mix(in srgb, var(--text) 46%, var(--bg));
}

.subagent-cube polygon {
    stroke: var(--line);
    stroke-width: 1;
    stroke-linejoin: round;
}

.subagent-cube [data-plate="top"] {
    fill: var(--bg);
}

.subagent-cube [data-plate="left"] {
    fill: color-mix(in srgb, var(--text) 8%, var(--bg));
}

.subagent-cube [data-plate="right"] {
    fill: color-mix(in srgb, var(--text) 16%, var(--bg));
}

.subagent-cube [data-shadow] {
    fill: color-mix(in srgb, #000 22%, transparent);
    stroke: none;
    transform-origin: 60px 51.6px;
}

.subagent-cube [data-side] {
    stroke: color-mix(in srgb, var(--ink) 66%, #000);
}

.subagent-cube [data-side="top"] {
    fill: color-mix(in srgb, var(--ink) 70%, #fff);
}

.subagent-cube [data-side="left"] {
    fill: var(--ink);
}

.subagent-cube [data-side="right"] {
    fill: color-mix(in srgb, var(--ink) 78%, #000);
}

.subagent-cube [data-mark] {
    fill: #fff;
}

/* A grey cube is light in the dark theme, so its mark is dark there. */
.dark .subagent-cube[data-plain] [data-mark] {
    fill: var(--bg);
}

.subagent-cube [data-glow] {
    fill: var(--ink);
    opacity: 0.2;
    filter: blur(5px);
}

.subagent-cube [data-ring] {
    fill: none;
    stroke: var(--ink);
    stroke-width: 2;
    opacity: 0;
    transform-origin: 60px 51.6px;
}

.subagent-cube [data-tick] {
    opacity: 0;
    transition: opacity var(--duration-pop);
}

.subagent-cube [data-tick] circle {
    fill: var(--tone-good);
    stroke: var(--bg);
    stroke-width: 2;
}

.subagent-cube [data-tick] path {
    fill: none;
    stroke: var(--bg);
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.subagent-cube[data-status="finished"] [data-tick] {
    opacity: 1;
}

.subagent-cube[data-status="finished"] [data-glow] {
    opacity: 0.13;
}

.subagent-cube[data-status="interrupted"] :is([data-glow], [data-shadow]) {
    opacity: 0;
}

.subagent-cube[data-status="interrupted"] [data-side] {
    fill: none;
    stroke: var(--line);
    stroke-dasharray: 3 3;
}

.subagent-cube[data-status="interrupted"] [data-mark] {
    fill: var(--line);
}

.subagent-cube:is([data-status="starting"], [data-status="waiting"]) [data-cube] {
    animation: subagent-breathe 1.8s ease-in-out 0.8s infinite;
}

.subagent-cube[data-status="running"] [data-cube] {
    animation: subagent-nod 2.6s ease-in-out 1.2s infinite;
}

.subagent-cube[data-new] [data-fall] {
    animation: subagent-fall 460ms cubic-bezier(0.3, 0, 0.5, 1) var(--wait, 0ms) both;
}

.subagent-cube[data-new] [data-shadow] {
    animation: subagent-shadow 460ms ease-in var(--wait, 0ms) both;
}

.subagent-cube[data-new] [data-ring] {
    animation: subagent-ring 900ms ease-out calc(380ms + var(--wait, 0ms));
}

@keyframes subagent-fall {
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

@keyframes subagent-shadow {
    from {
        opacity: 0;
        transform: scale(0.4);
    }
}

@keyframes subagent-ring {
    0% {
        opacity: 0.9;
        transform: scale(0.45);
    }

    100% {
        opacity: 0;
        transform: scale(1.35);
    }
}

@keyframes subagent-nod {
    0%,
    55%,
    100% {
        transform: translateY(0);
    }

    28% {
        transform: translateY(-4px);
    }
}

@keyframes subagent-breathe {
    50% {
        opacity: 0.72;
    }
}

@media (prefers-reduced-motion: reduce) {
    .subagent-cube * {
        animation: none !important;
        transition: none !important;
    }
}
</style>
