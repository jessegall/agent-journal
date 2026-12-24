<script setup lang="ts">
import type { DockItemData } from "@generated/types/chat";

/**
 * The cards of the dock one below the other with a thin line between them, each folding open when it comes and shut
 * when it goes, so the cards beside it slide along.
 */

// ----------[ Setup ]----------

defineProps<{
    items: DockItemData[];
}>();

const emit = defineEmits<{
    arrived: [element: Element];
    leaving: [element: Element];
}>();
</script>

<template>
    <TransitionGroup
        tag="div"
        name="dock-fold"
        class="[&>*+*>*>*]:border-t [&>*+*>*>*]:border-line"
        @after-enter="emit('arrived', $event)"
        @before-leave="emit('leaving', $event)"
    >
        <template v-for="item in items" :key="item.key">
            <div class="dock-fold">
                <div><slot :item="item" /></div>
            </div>
        </template>
    </TransitionGroup>
</template>
