<script setup lang="ts">
import DialogPanel from "./DialogPanel.vue";
import DialogRoot from "./DialogRoot.vue";
import Scrim from "./Scrim.vue";
import AlertHeader from "@components/dialog/AlertHeader.vue";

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
            <footer class="flex justify-end gap-2 border-t border-line bg-bg-2 px-5 py-3">
                <slot name="footer" />
            </footer>
        </DialogPanel>
    </DialogRoot>
</template>
