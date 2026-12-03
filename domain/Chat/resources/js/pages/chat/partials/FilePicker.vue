<script setup lang="ts">
import Input from "@components/form/Input.vue";
import { useTemplateRef } from "vue";

/**
 * A hidden file chooser that the part around it opens from its own button; it hands back the files chosen and is
 * ready for the same files again.
 */
defineProps<{ multiple?: boolean }>();
const emit = defineEmits<{ chosen: [files: File[]] }>();
const element = useTemplateRef<InstanceType<typeof Input>>("element");

function open(): void {
    element.value?.openFilePicker();
}

defineExpose({ open });
</script>

<template>
    <Input ref="element" file :multiple="multiple" hidden v-bind="$attrs" @click.stop @files="emit('chosen', $event)" />
</template>
