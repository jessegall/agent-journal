<script setup lang="ts">
import DialogTitle from "@components/dialog/DialogTitle.vue";
import CloseButton from "@components/button/CloseButton.vue";
import { translate } from "@shared/translate";

/**
 * The top of a dialog: its title, or a title of its own in the default slot, what stands beside it, and the cross.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    description?: string;
    descriptionId?: string;
}>();

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <header class="flex shrink-0 items-start gap-2 pt-3 pr-3 pl-4">
        <slot name="leading" />
        <div class="min-w-0 flex-1 pt-0.5">
            <slot>
                <DialogTitle wraps>{{ title }}</DialogTitle>
                <template v-if="description">
                    <p :id="descriptionId" class="m-0 mt-0.5 text-card text-pretty text-text-3">{{ description }}</p>
                </template>
            </slot>
        </div>
        <slot name="trailing" />
        <CloseButton :label="translate('core.frontend.dialog.header.close')" @click="emit('close')" />
    </header>
</template>
