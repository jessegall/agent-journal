<script setup lang="ts">
import DialogFooter from "@components/dialog/DialogFooter.vue";
import DialogHeader from "@components/dialog/DialogHeader.vue";
import DialogPanel from "@components/dialog/DialogPanel.vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import Scrim from "@components/dialog/Scrim.vue";

/**
 * The last check before something that cannot be undone. Escape, the cross and the page behind it are the way out.
 */

// ----------[ Setup ]----------

defineProps<{
    open: boolean;
    title: string;
    description?: string;
    initialFocus?: string;
}>();

defineEmits<{
    close: [];
}>();
</script>

<template>
    <DialogRoot :open="open" :initial-focus="initialFocus" is-sheet-on-phone @close="$emit('close')">
        <Scrim @close="$emit('close')" />
        <DialogPanel
            size="xs"
            role="alertdialog"
            :label="title"
            header
            :described="description !== undefined"
            class="mx-4"
        >
            <template #header="{ descriptionId }">
                <DialogHeader
                    :title="title"
                    :description="description"
                    :description-id="descriptionId"
                    @close="$emit('close')"
                />
            </template>
            <slot />
            <DialogFooter class="pt-5.5"><slot name="footer" /></DialogFooter>
        </DialogPanel>
    </DialogRoot>
</template>
