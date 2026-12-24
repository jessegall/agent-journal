<script setup lang="ts">
/**
 * A part of the dock that slides up while it opens from no height, and folds shut when it goes, so what stands above
 * the dock moves along; with reduced motion it is there or gone at once. It fades out sooner than it folds, as a card
 * that goes back to the chat shows there by then. What sticks inside it still sticks to its scroller.
 */

// ----------[ Setup ]----------

defineProps<{
    isShown: boolean;
}>();

const emit = defineEmits<{
    leaving: [element: Element];
}>();
</script>

<template>
    <Transition name="dock-fold" @before-leave="emit('leaving', $event)">
        <template v-if="isShown">
            <div class="dock-fold"><slot /></div>
        </template>
    </Transition>
</template>

<style>
.dock-fold {
    display: grid;
    grid-template-rows: 1fr;
    grid-template-columns: minmax(0, 1fr);
}

.dock-fold > * {
    min-height: 0;
    overflow: clip;
}

.dock-fold-enter-active,
.dock-fold-leave-active {
    transition:
        grid-template-rows var(--duration-view) var(--ease-journal),
        opacity var(--duration-view) var(--ease-journal);
}

.dock-fold-leave-active {
    transition-duration: var(--duration-view), var(--duration-hover);
}

.dock-fold-enter-active > * {
    animation: dock-slide-up var(--duration-view) var(--ease-journal);
}

.dock-fold-enter-from,
.dock-fold-leave-to {
    grid-template-rows: 0fr;
    opacity: 0;
}

@keyframes dock-slide-up {
    from {
        transform: translateY(12px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .dock-fold-enter-active,
    .dock-fold-leave-active {
        transition: none;
    }

    .dock-fold-enter-active > * {
        animation: none;
    }
}
</style>
