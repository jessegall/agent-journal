<script setup lang="ts">
import DialogPanel from "@components/dialog/DialogPanel.vue";
import DialogBody from "@components/dialog/DialogBody.vue";
import DialogFooter from "@components/dialog/DialogFooter.vue";
import DialogHeader from "@components/dialog/DialogHeader.vue";
withDefaults(defineProps<{ title: string; size?: "sm" | "md" | "lg"; header?: boolean; flush?: boolean; closeLabel?: string }>(),
    { size: "md", header: true, flush: false, closeLabel: "Close" });
const emit = defineEmits<{ close: [] }>();
</script>
<template>
    <DialogPanel :size="size" :label="title" :header="header || !!$slots.header">
        <template #header="{ titleId }">
            <slot name="header" :title-id="titleId">
                <template v-if="header">
                    <DialogHeader :title="title" :close-label="closeLabel" @close="emit('close')" />
                </template>
            </slot>
        </template>
        <template v-if="$slots.description" #description><slot name="description" /></template>
        <DialogBody :flush="flush"><slot /></DialogBody>
        <template v-if="$slots.footer">
            <DialogFooter>
                <template v-if="$slots.secondary" #secondary><slot name="secondary" /></template>
                <slot name="footer" />
            </DialogFooter>
        </template>
    </DialogPanel>
</template>
