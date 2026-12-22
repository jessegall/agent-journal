<script setup lang="ts">
/**
 * A part of the dock that opens up from no height when it comes and folds shut when it goes, so what stands above the
 * dock moves along; with reduced motion it is there or gone at once. One that moves between the chat and the dock
 * rises into its place and is gone at once instead. What sticks inside it still sticks to its scroller.
 */

// ----------[ Setup ]----------

defineProps<{
    isShown: boolean;
    isMove?: boolean;
}>();

const emit = defineEmits<{
    leaving: [element: Element];
}>();
</script>

<template>
    <Transition :name="isMove ? 'dock-rise' : 'dock-fold'" @before-leave="emit('leaving', $event)">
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

.dock-fold-enter-from,
.dock-fold-leave-to {
    grid-template-rows: 0fr;
    opacity: 0;
}

.dock-rise-enter-active {
    animation: dock-rise var(--duration-pop) var(--ease-journal);
}

.dock-rise-leave-active {
    display: none;
}

@keyframes dock-rise {
    from {
        opacity: 0;
        transform: translateY(4px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .dock-fold-enter-active,
    .dock-fold-leave-active {
        transition: none;
    }

    .dock-rise-enter-active {
        animation: none;
    }
}
</style>
