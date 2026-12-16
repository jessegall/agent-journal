<script setup lang="ts">
/**
 * What is dragged, drawn beside the pointer while it moves; the slot holds it.
 */

// ----------[ Setup ]----------

defineProps<{
    x: number;
    y: number;
}>();

const OFFSET = { x: 10, y: 8 };
</script>

<template>
    <Teleport to="body">
        <div
            aria-hidden="true"
            class="pointer-events-none fixed z-(--z-drop-preview) w-55 -rotate-1 rounded-field border border-border-3 bg-raised px-3 py-2 shadow-pop"
            :style="{ left: `${x + OFFSET.x}px`, top: `${y + OFFSET.y}px` }"
            data-drag-ghost
        >
            <slot />
        </div>
    </Teleport>
</template>
