<script setup lang="ts">
/**
 * Rolls a line of text over to the next: the old one leaves upward, then the new one rises from below. The line inside
 * has a key that changes with its text.
 */
</script>

<template>
    <Transition name="roll" mode="out-in" type="transition">
        <slot />
    </Transition>
</template>

<style>
.roll-enter-active {
    transition:
        opacity 180ms ease,
        transform 180ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

.roll-leave-active {
    transition:
        opacity 150ms ease,
        transform 150ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

.roll-enter-from {
    opacity: 0;
    transform: translateY(10px);
}

.roll-leave-to {
    opacity: 0;
    transform: translateY(-10px);
}
</style>
