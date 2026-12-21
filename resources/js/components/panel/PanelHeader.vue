<script setup lang="ts">
import CloseButton from "@components/button/CloseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";

/**
 * The top of a panel beside a page: the way back to its list while a record is open, its name, or its tabs in their place, its menu straight after it, then the buttons
 * that act and the cross alone at the right.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        title: string;
        closeLabel?: string;
        backHref?: string;
        backLabel?: string;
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
        <template v-if="backHref">
            <IconButton icon="back" :label="backLabel ?? ''" :href="backHref" class="-ml-1 flex-none" data-panel-back />
        </template>
        <slot name="tabs">
            <h2 class="m-0 min-w-0 truncate text-body font-medium" data-panel-heading>{{ title }}</h2>
        </slot>
        <slot name="menu" />
        <span class="flex-1" />
        <slot />
        <CloseButton :label="closeLabel" data-panel-close @click="emit('close')" />
    </header>
</template>
