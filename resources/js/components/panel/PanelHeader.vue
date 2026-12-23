<script setup lang="ts">
import CloseButton from "@components/button/CloseButton.vue";
import { translate } from "@shared/translate";

/**
 * The top of a panel beside a page: its name, or its tabs in their place, and at the right the buttons that act, its menu
 * and the cross.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        title: string;
        closeLabel?: string;
    }>(),
    {
        closeLabel: () => translate("core.frontend.dialog.header.close"),
    },
);

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <header
        class="flex h-11 flex-none items-center gap-1 pr-2"
        :class="$slots.tabs ? 'border-b border-line pl-2' : 'pl-4'"
        data-panel-header
    >
        <slot name="tabs">
            <h2 class="m-0 min-w-0 truncate text-body font-medium" data-panel-heading>{{ title }}</h2>
        </slot>
        <span class="flex-1" />
        <slot />
        <slot name="menu" />
        <CloseButton :label="closeLabel" data-panel-close @click="emit('close')" />
    </header>
</template>
