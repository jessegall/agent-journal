<script setup lang="ts">
import DialogPanel from "@components/dialog/DialogPanel.vue";
import DialogBody from "@components/dialog/DialogBody.vue";
import DialogFooter from "@components/dialog/DialogFooter.vue";
import DialogHeader from "@components/dialog/DialogHeader.vue";
import { provideDialogStepHeadings } from "@/composables/stepHeading";

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        title: string;
        size?: "sm" | "md" | "lg";
        header?: boolean;
    }>(),
    {
        size: "md",
        header: true,
    },
);

const emit = defineEmits<{
    close: [];
}>();

// ----------[ Lifecycle ]----------

provideDialogStepHeadings();
</script>
<template>
    <DialogPanel :size="size" :label="title" :header="header || !!$slots.header">
        <template #header="{ titleId }">
            <template v-if="header || $slots.header">
                <DialogHeader :title="title" @close="emit('close')">
                    <template v-if="$slots.header" #default>
                        <slot name="header" :title-id="titleId" />
                    </template>
                </DialogHeader>
            </template>
        </template>
        <template v-if="$slots.description" #description><slot name="description" /></template>
        <DialogBody><slot /></DialogBody>
        <template v-if="$slots.footer">
            <DialogFooter>
                <template v-if="$slots.secondary" #secondary><slot name="secondary" /></template>
                <slot name="footer" />
            </DialogFooter>
        </template>
    </DialogPanel>
</template>
