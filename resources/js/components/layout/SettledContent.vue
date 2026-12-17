<script setup lang="ts">
import { inject, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { easedHeightSettlesKey } from "./easedHeight";

/**
 * Content that stays hidden while the EasedHeight around it eases to its height, then fades in; outside an EasedHeight,
 * with reduced motion, or when the height does not change, it shows at once or after the easing's length.
 */

// ----------[ Setup ]----------

const SETTLE_LIMIT_MS = 260;

// ----------[ State ]----------

const isShown = ref(false);
let limitTimer: number | undefined;

// ----------[ Composables ]----------

const settles = inject(easedHeightSettlesKey, null);

// ----------[ Watchers ]----------

watch(() => settles?.value, show);

// ----------[ Lifecycle ]----------

onMounted(waitForSettle);

onBeforeUnmount(() => window.clearTimeout(limitTimer));

// ----------[ Methods ]----------

function waitForSettle(): void {
    if (settles === null || prefersReducedMotion()) return show();

    limitTimer = window.setTimeout(show, SETTLE_LIMIT_MS);
}

function prefersReducedMotion(): boolean {
    return window.matchMedia?.("(prefers-reduced-motion: reduce)").matches === true;
}

function show(): void {
    window.clearTimeout(limitTimer);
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
