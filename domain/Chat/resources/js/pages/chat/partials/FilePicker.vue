<script setup lang="ts">
import { useTemplateRef } from "vue";

/**
 * A hidden file chooser that the part around it opens from its own button; it hands back the files chosen and is
 * ready for the same files again.
 */
defineProps<{ multiple?: boolean }>();
const emit = defineEmits<{ chosen: [files: File[]] }>();
const element = useTemplateRef<HTMLInputElement>("element");

function open(): void {
    element.value?.click();
}

function take(): void {
    const input = element.value;
    const files = Array.from(input?.files ?? []);

    if (input !== null) {
        input.value = "";
    }

    emit("chosen", files);
}

defineExpose({ open });
</script>

<template>
    <input ref="element" type="file" :multiple="multiple" hidden v-bind="$attrs" @click.stop @change="take" />
</template>
