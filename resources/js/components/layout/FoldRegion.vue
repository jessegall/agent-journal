<script setup lang="ts">
/**
 * Content that folds away to nothing and opens again, easing its height and fading; folded, it stays in the page but
 * cannot be reached, so nothing typed in it is lost.
 */

// ----------[ Setup ]----------

defineProps<{
    isOpen: boolean;
}>();
</script>

<template>
    <div
        class="grid transition-[grid-template-rows] duration-(--duration-pop) ease-journal motion-reduce:transition-none"
        :class="isOpen ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
        data-fold-region
    >
        <div
            class="min-h-0 overflow-hidden transition-opacity duration-(--duration-hover) ease-journal motion-reduce:transition-none"
            :class="isOpen ? 'opacity-100' : 'opacity-0'"
            :inert="!isOpen"
        >
            <slot />
        </div>
    </div>
</template>
