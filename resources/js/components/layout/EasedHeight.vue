<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from "vue";

/**
 * Holds content that changes its height, such as a dialog body that loads, and eases to each new height instead of
 * jumping to it.
 */

// ----------[ State ]----------

const height = ref<number | null>(null);
const content = useTemplateRef<HTMLElement>("content");
const growth = new ResizeObserver(measure);

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (content.value) growth.observe(content.value);
});

onBeforeUnmount(() => growth.disconnect());

// ----------[ Methods ]----------

function measure(): void {
    height.value = content.value?.offsetHeight ?? null;
}
</script>

<template>
    <div
        class="overflow-hidden transition-[height] duration-(--duration-pop) ease-journal motion-reduce:transition-none"
        :style="height === null ? undefined : { height: `${height}px` }"
        data-eased-height
    >
        <div ref="content"><slot /></div>
    </div>
</template>
