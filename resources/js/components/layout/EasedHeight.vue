<script setup lang="ts">
import { onBeforeUnmount, onMounted, provide, readonly, ref, useTemplateRef } from "vue";
import { easedHeightEasingKey, prefersReducedMotion } from "./easedHeight";

/**
 * Holds content that changes its height, such as a dialog body that loads, and eases to each new height instead of
 * jumping to it; it shares whether it is easing, for content that shows only once its height has settled.
 */

// ----------[ State ]----------

const height = ref<number | null>(null);
const content = useTemplateRef<HTMLElement>("content");
const isEasing = ref(false);
const growth = new ResizeObserver(measure);

// ----------[ Composables ]----------

provide(easedHeightEasingKey, readonly(isEasing));

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (content.value) growth.observe(content.value);
});

onBeforeUnmount(() => growth.disconnect());

// ----------[ Methods ]----------

function measure(): void {
    const measured = content.value?.offsetHeight ?? null;

    isEasing.value = height.value !== null && measured !== height.value && !prefersReducedMotion();
    height.value = measured;
}

function endEasing(event: TransitionEvent): void {
    if (event.target === event.currentTarget && event.propertyName === "height") isEasing.value = false;
}
</script>

<template>
    <div
        class="overflow-hidden transition-[height] duration-(--duration-pop) ease-journal motion-reduce:transition-none"
        :style="height === null ? undefined : { height: `${height}px` }"
        data-eased-height
        @transitionend="endEasing"
    >
        <div ref="content"><slot /></div>
    </div>
</template>
