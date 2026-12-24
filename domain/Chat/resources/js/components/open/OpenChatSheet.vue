<script setup lang="ts">
import Scrim from "@components/dialog/Scrim.vue";

/**
 * An open chat on a phone: a sheet over the page, which stays in sight above it, and below the menus of the chat. A press
 * beside it minimises the chat.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    minimise: [];
}>();
</script>

<template>
    <div class="fixed inset-0 z-(--z-sidebar)">
        <Scrim @close="emit('minimise')" />
        <section
            v-bind="$attrs"
            role="region"
            :aria-label="title"
            class="absolute inset-x-2 top-28 bottom-2 z-(--z-dialog) flex flex-col overflow-hidden rounded-composer border border-border-3 bg-bg-2 text-text shadow-(--shadow-window) [--icon-ground:var(--bg-2)]"
        >
            <header class="flex h-13 shrink-0 items-center gap-0.5 border-b border-line pr-1 pl-3.5">
                <slot name="title" />
                <slot name="controls" />
            </header>
            <div class="min-h-0 flex-1"><slot /></div>
        </section>
    </div>
</template>
