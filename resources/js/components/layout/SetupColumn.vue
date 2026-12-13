<script setup lang="ts">
import { setupSlide } from "@/layouts/setupSlide";
import type { SetupHeaderData, SetupStepLayoutData } from "@generated/types/core";

/**
 * The column of a setup step, sliding in from its side; a form that Enter submits on a page that has one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    stage: SetupHeaderData["stage"];
    layout: SetupStepLayoutData;
    isForm: boolean;
}>();

const emit = defineEmits<{
    submit: [];
}>();

const SLIDE = setupSlide.transitionTo(props.stage);
</script>

<template>
    <Transition appear :name="SLIDE">
        <component
            :is="isForm ? 'form' : 'div'"
            class="relative mt-6 mb-[52px] flex w-[calc(100%-32px)] flex-col gap-5"
            :class="[
                layout.isWide ? 'max-w-[560px]' : 'max-w-[520px]',
                layout.isCentred ? 'items-center text-center' : '',
            ]"
            :novalidate="isForm || undefined"
            data-setup-column
            @submit.prevent="emit('submit')"
        >
            <slot />
        </component>
    </Transition>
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
