<script setup lang="ts">
import DialogTitle from "@components/dialog/DialogTitle.vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";

/**
 * The top of a Dialog, 48 high with padding 0 8 0 16 and a --line border below: a leading slot (an Avatar), the
 * DialogTitle that takes the free width, or the dialog's own title row in the default slot, a trailing slot (guide
 * dots) and a close IconButton that emits close.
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
    <header class="flex h-12 shrink-0 items-center gap-2.5 border-b border-line pr-2 pl-4">
        <slot name="leading" />
        <div class="min-w-0 flex-1 leading-tight">
            <slot>
                <DialogTitle>{{ title }}</DialogTitle>
                <p v-if="description" class="truncate text-small text-text-3">{{ description }}</p>
            </slot>
        </div>
        <slot name="trailing" />
        <IconButton
            icon="close"
            :label="translate('core.frontend.dialog.header.close')"
            :tooltip="false"
            @click="emit('close')"
        />
    </header>
</template>
