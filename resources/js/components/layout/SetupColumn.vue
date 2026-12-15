<script setup lang="ts">
import CenteredState from "@components/layout/CenteredState.vue";
import { setupSlide } from "@/layouts/setupSlide";
import type { SetupHeaderData, SetupStepLayoutData } from "@generated/types/core";

/**
 * The column of a setup step in the middle of the page, sliding in from its side.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    stage: SetupHeaderData["stage"];
    layout: SetupStepLayoutData;
}>();

const SLIDE = setupSlide.transitionTo(props.stage);
</script>

<template>
    <CenteredState element="main">
        <Transition appear :name="SLIDE">
            <div
                class="relative mt-6 mb-[52px] w-[calc(100%-32px)]"
                :class="layout.isWide ? 'max-w-[560px]' : 'max-w-[520px]'"
                data-setup-column
            >
                <slot />
            </div>
        </Transition>
    </CenteredState>
</template>

<style scoped>
.slide-forward-enter-active,
.slide-back-enter-active {
    transition:
        opacity 280ms cubic-bezier(0.2, 0.7, 0.2, 1),
        transform 280ms cubic-bezier(0.2, 0.7, 0.2, 1);
}

.slide-forward-enter-from {
    opacity: 0;
    transform: translateX(24px);
}

.slide-back-enter-from {
    opacity: 0;
    transform: translateX(-24px);
}

@media (prefers-reduced-motion: reduce) {
    .slide-forward-enter-active,
    .slide-back-enter-active {
        transition: none;
    }
}
</style>
