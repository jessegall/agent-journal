<script setup lang="ts">
import { computed } from "vue";
import CreationDialog from "@components/dialog/CreationDialog.vue";
import type { CreationFormData } from "@generated/types/core";

/**
 * The form of a new task over any page, its brief filled with the words it was opened with.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: CreationFormData;
    brief: string;
}>();

const emit = defineEmits<{
    close: [];
}>();

const BRIEF = "brief";

// ----------[ Computed ]----------

const form = computed(() => {
    if (!props.content) return null;

    const fields = props.content.fields.map((field) =>
        field.name === BRIEF ? { ...field, value: props.brief } : field,
    );

    return { ...props.content, fields };
});
</script>

<template>
    <template v-if="form">
        <CreationDialog open :form="form" @close="emit('close')" />
    </template>
</template>
