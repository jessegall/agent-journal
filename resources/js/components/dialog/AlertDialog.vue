<script setup lang="ts">
import AlertHeader from "@components/dialog/AlertHeader.vue";
import DialogFooter from "@components/dialog/DialogFooter.vue";
import DialogPanel from "@components/dialog/DialogPanel.vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import Scrim from "@components/dialog/Scrim.vue";

/**
 * The last check before something that cannot be undone. Escape and the page behind it are the way out.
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
    <DialogRoot :open="open" position="top-180" :initial-focus="initialFocus" @close="$emit('close')">
        <Scrim @close="$emit('close')" />
        <DialogPanel
            size="xs"
            role="alertdialog"
            :label="title"
            header
            :described="description !== undefined"
            class="mx-4"
        >
            <template #header="{ titleId, descriptionId }">
                <AlertHeader
                    :title-id="titleId"
                    :title="title"
                    :description="description"
                    :description-id="descriptionId"
                >
                    <template #mark><slot name="mark" /></template>
                </AlertHeader>
            </template>
            <DialogFooter><slot name="footer" /></DialogFooter>
        </DialogPanel>
    </DialogRoot>
</template>
