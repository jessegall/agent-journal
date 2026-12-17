<script setup lang="ts">
import { onBeforeUnmount, onMounted, provide, readonly, ref, useTemplateRef } from "vue";
import { easedHeightSettlesKey } from "./easedHeight";

/**
 * Holds content that changes its height, such as a dialog body that loads, and eases to each new height instead of
 * jumping to it; it counts each easing that ends, for content that shows only once its height has settled.
 */

// ----------[ State ]----------

const height = ref<number | null>(null);
const content = useTemplateRef<HTMLElement>("content");
const settles = ref(0);
const growth = new ResizeObserver(measure);

// ----------[ Composables ]----------

provide(easedHeightSettlesKey, readonly(settles));

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (content.value) growth.observe(content.value);
});

onBeforeUnmount(() => growth.disconnect());

// ----------[ Methods ]----------

function measure(): void {
    height.value = content.value?.offsetHeight ?? null;
}

function countSettle(event: TransitionEvent): void {
    if (event.target === event.currentTarget && event.propertyName === "height") settles.value += 1;
}
</script>

<template>
    <div
        class="overflow-hidden transition-[height] duration-(--duration-pop) ease-journal motion-reduce:transition-none"
        :style="height === null ? undefined : { height: `${height}px` }"
        data-eased-height
        @transitionend="countSettle"
    >
        <div ref="content"><slot /></div>
    </div>
</template>
