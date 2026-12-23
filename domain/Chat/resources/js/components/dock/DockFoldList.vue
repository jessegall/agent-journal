<script setup lang="ts">
import type { DockItemData } from "@generated/types/chat";

/**
 * The cards of the dock one below the other with a thin line between them, each folding open when it comes and shut
 * when it goes. One that moves between the chat and the dock rises into its place and is gone at once instead.
 */

// ----------[ Setup ]----------

defineProps<{
    items: DockItemData[];
    isMove?: boolean;
}>();

const emit = defineEmits<{
    arrived: [element: Element];
    leaving: [element: Element];
}>();
</script>

<template>
    <TransitionGroup
        tag="div"
        :name="isMove ? 'dock-rise' : 'dock-fold'"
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
