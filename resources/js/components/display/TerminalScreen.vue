<script setup lang="ts">
import { useTemplateRef } from "vue";

/**
 * A terminal that fills its place: light monospace text on the terminal's dark ground, scrolling within its height.
 * Its owner can move it to its newest lines.
 */
const screen = useTemplateRef<HTMLElement>("screen");

function showNewestLines(): void {
    screen.value?.scrollTo({ top: screen.value.scrollHeight });
}

defineExpose({ showNewestLines });
</script>

<template>
    <div
        ref="screen"
        class="min-h-0 flex-1 overflow-y-auto bg-term font-mono text-small leading-[1.45] text-term-out"
        data-terminal-screen
    >
        <slot />
    </div>
</template>
