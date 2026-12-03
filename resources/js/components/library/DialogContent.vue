<script setup lang="ts">
import DialogPanel from "./DialogPanel.vue";
import DialogBody from "./DialogBody.vue";
import DialogFooter from "./DialogFooter.vue";
import DialogHeader from "./DialogHeader.vue";
withDefaults(defineProps<{ title: string; size?: "sm" | "md" | "lg"; header?: boolean; flush?: boolean; closeLabel?: string }>(),
    { size: "md", header: true, flush: false, closeLabel: "Close" });
const emit = defineEmits<{ close: [] }>();
</script>
<template>
    <DialogPanel :size="size" :label="title" :header="header || !!$slots.header">
        <template #header="{ titleId }">
            <slot name="header" :title-id="titleId">
                <DialogHeader v-if="header" :title="title" :close-label="closeLabel" @close="emit('close')" />
            </slot>
        </template>
        <template v-if="$slots.description" #description><slot name="description" /></template>
        <DialogBody :flush="flush"><slot /></DialogBody>
        <DialogFooter v-if="$slots.footer">
            <template v-if="$slots.secondary" #secondary><slot name="secondary" /></template>
            <slot name="footer" />
        </DialogFooter>
    </DialogPanel>
</template>
