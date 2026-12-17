<script setup lang="ts">
import { inject, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { easedHeightEasingKey, prefersReducedMotion } from "./easedHeight";

/**
 * Content that stays hidden while the EasedHeight around it eases to the content's height, and fades in once the height
 * has stayed put for a moment; outside an EasedHeight, or with reduced motion, it shows at once.
 */

// ----------[ Setup ]----------

const SETTLE_LIMIT_MS = 600;
const QUIET_MS = 80;

// ----------[ State ]----------

const isShown = ref(false);
let limitTimer: number | undefined;
let quietTimer: number | undefined;

// ----------[ Composables ]----------

const isEasing = inject(easedHeightEasingKey, null);

// ----------[ Watchers ]----------

watch(() => isEasing?.value, showWhenSettled);

// ----------[ Lifecycle ]----------

onMounted(waitForHeight);

onBeforeUnmount(() => {
    window.clearTimeout(limitTimer);
    window.clearTimeout(quietTimer);
});

// ----------[ Methods ]----------

function waitForHeight(): void {
    if (isEasing === null || prefersReducedMotion()) return show();

    limitTimer = window.setTimeout(show, SETTLE_LIMIT_MS);
    window.requestAnimationFrame(() => window.requestAnimationFrame(showWhenSettled));
}

function showWhenSettled(): void {
    window.clearTimeout(quietTimer);

    if (isEasing?.value !== true) quietTimer = window.setTimeout(show, QUIET_MS);
}

function show(): void {
    window.clearTimeout(limitTimer);
    window.clearTimeout(quietTimer);
    isShown.value = true;
}
</script>

<template>
    <div
        class="transition-opacity duration-150 ease-journal motion-reduce:transition-none"
        :class="isShown ? 'opacity-100' : 'opacity-0'"
        :data-settled="isShown || undefined"
        data-settled-content
    >
        <slot />
    </div>
</template>
