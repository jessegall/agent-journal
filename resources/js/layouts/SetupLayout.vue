<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { usePreferredReducedMotion } from "@vueuse/core";
import { useLiveConnection } from "@/composables/useLiveConnection";
import { isProtectedViewOpen, useRecoveryGate } from "@/composables/protectedView";

/**
 * The frame a setup's steps share outside the app shell: it holds the tab's live connection across the steps, so a step
 * that waits on something is told when it happens.
 */
useRecoveryGate();
useLiveConnection();

const page = usePage();
const motion = usePreferredReducedMotion();
const STEP_DURATION = 200;
const timing = { duration: STEP_DURATION, easing: "ease-out" };
let leavingHeight: number | null = null;

function columnIn(step: Element): HTMLElement | null {
    return step.querySelector<HTMLElement>("[data-setup-column]");
}

function measureLeavingStep(step: Element): void {
    step.setAttribute("inert", "");
    const column = columnIn(step);
    leavingHeight = column === null ? null : column.getBoundingClientRect().height;
}

function resizeEnteringStep(step: Element): void {
    const previousHeight = leavingHeight;
    leavingHeight = null;

    if (previousHeight === null || motion.value === "reduce") return;

    const column = columnIn(step);
    if (column === null) return;

    const height = column.getBoundingClientRect().height;
    if (height === previousHeight) return;

    const sizes = [{ height: `${previousHeight}px` }, { height: `${height}px` }];
    column.animate(sizes, timing);
}
</script>

<template>
    <div v-show="isProtectedViewOpen" class="relative" :style="{ '--setup-step-duration': `${STEP_DURATION}ms` }">
        <Transition
            name="setup-change"
            :css="motion !== 'reduce'"
            @before-leave="measureLeavingStep"
            @enter="resizeEnteringStep"
        >
            <div :key="page.component">
                <slot />
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.setup-change-enter-active,
.setup-change-leave-active {
    transition: opacity var(--setup-step-duration) ease-out;
}

.setup-change-leave-active {
    position: absolute;
    z-index: 1;
    inset-inline: 0;
    top: 0;
    pointer-events: none;
}

.setup-change-leave-active :deep([data-setup-step]) {
    background: transparent;
}

.setup-change-leave-active :deep([data-setup-header]) {
    visibility: hidden;
}

.setup-change-enter-active :deep([data-setup-column] > :not([data-setup-heading])),
.setup-change-leave-active :deep([data-setup-column] > :not([data-setup-heading])) {
    transition: opacity var(--setup-step-duration) ease-out;
}

.setup-change-enter-active :deep([data-setup-heading]),
.setup-change-leave-active :deep([data-setup-heading]) {
    transition:
        opacity 140ms ease-out,
        transform 140ms ease-out;
}

.setup-change-enter-from :deep([data-setup-column] > *),
.setup-change-leave-to :deep([data-setup-column] > *) {
    opacity: 0;
}

.setup-change-enter-from :deep([data-setup-heading]) {
    transform: translateY(6px);
}

.setup-change-leave-to :deep([data-setup-heading]) {
    transform: translateY(-6px);
}
</style>
