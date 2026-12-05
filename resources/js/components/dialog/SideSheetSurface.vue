<script setup lang="ts">
import { nextTick, useTemplateRef, watch } from "vue";
import Scrim from "./Scrim.vue";

/**
 * The surface of a full-height sheet from the right, over its backdrop: named for screen readers, and given focus when
 * it opens.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ label: string; isOpen: boolean }>();
const emit = defineEmits<{ close: []; closed: [] }>();

const section = useTemplateRef<HTMLElement>("section");

watch(
    () => props.isOpen,
    (isOpen) => {
        if (isOpen) void nextTick(() => section.value?.focus());
    },
    { immediate: true },
);

function stopInteraction(layer: Element): void {
    layer.setAttribute("inert", "");
}
</script>

<template>
    <Transition name="side-sheet" appear @before-leave="stopInteraction" @after-leave="emit('closed')">
        <div v-if="isOpen" class="absolute inset-0 isolate overflow-hidden">
            <Scrim @close="emit('close')" />
            <section
                v-bind="$attrs"
                ref="section"
                tabindex="-1"
                role="region"
                :aria-label="label"
                class="side-sheet-surface absolute inset-y-0 right-0 z-[calc(var(--z-scrim)+1)] flex w-[min(560px,calc(100%-16px))] flex-col overflow-hidden border-l border-border-2 bg-raised shadow-lg outline-none"
            >
                <slot />
            </section>
        </div>
    </Transition>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    /* The wrapper's duration keeps both children mounted for the whole transition. */
    .side-sheet-enter-active,
    .side-sheet-leave-active {
        transition: opacity var(--duration-pop) ease;
    }

    .side-sheet-enter-active .side-sheet-surface,
    .side-sheet-leave-active .side-sheet-surface {
        transition: transform var(--duration-pop) ease;
    }

    .side-sheet-enter-active :deep([data-scrim]),
    .side-sheet-leave-active :deep([data-scrim]) {
        transition: opacity var(--duration-pop) ease;
    }

    .side-sheet-enter-from .side-sheet-surface,
    .side-sheet-leave-to .side-sheet-surface {
        transform: translateX(100%);
    }

    .side-sheet-enter-from :deep([data-scrim]),
    .side-sheet-leave-to :deep([data-scrim]) {
        opacity: 0;
    }
}

.side-sheet-leave-active {
    pointer-events: none;
}
</style>
