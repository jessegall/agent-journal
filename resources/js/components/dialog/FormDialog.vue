<script setup lang="ts">
import CreationDialog from "@components/dialog/CreationDialog.vue";
import type { CreationFormData } from "@/generated/types/core";

/**
 * A form that is read when its dialog opens.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: CreationFormData;
}>();

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <template v-if="content">
        <CreationDialog open :form="content" @close="emit('close')" />
    </template>
</template>
