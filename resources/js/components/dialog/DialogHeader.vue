<script setup lang="ts">
import DialogTitle from "@components/dialog/DialogTitle.vue";
import CloseButton from "@components/button/CloseButton.vue";
import { translate } from "@shared/translate";

/**
 * The bar on top of a dialog: its title, or a title of its own in the default slot, what stands beside it, and the cross.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    description?: string;
}>();

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <header class="flex h-11 shrink-0 items-center gap-2.5 border-b border-line pr-2 pl-4">
        <slot name="leading" />
        <div class="min-w-0 flex-1 leading-tight">
            <slot>
                <DialogTitle>{{ title }}</DialogTitle>
                <template v-if="description">
                    <p class="truncate text-small text-text-3">{{ description }}</p>
                </template>
            </slot>
        </div>
        <slot name="trailing" />
        <CloseButton :label="translate('core.frontend.dialog.header.close')" @click="emit('close')" />
    </header>
</template>
