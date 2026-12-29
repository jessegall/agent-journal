<script setup lang="ts">
import { computed } from "vue";
import FormDialog from "@components/dialog/FormDialog.vue";
import type { CreationFormData, DialogDraftData } from "@generated/types/core";

/**
 * The form of a new task over any page, its brief filled with the words it was opened with, when there are any.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        content?: CreationFormData;
        brief?: string;
        isDrafted?: boolean;
        draft?: DialogDraftData | null;
    }>(),
    {
        content: undefined,
        brief: undefined,
        isDrafted: false,
        draft: null,
    },
);

const emit = defineEmits<{
    close: [];
}>();

const BRIEF = "brief";

// ----------[ Computed ]----------

const form = computed(() => {
    const { content, brief } = props;

    if (!content || brief === undefined) return content;

    const fields = content.fields.map((field) => (field.name === BRIEF ? { ...field, value: brief } : field));

    return { ...content, fields };
});
</script>

<template>
    <FormDialog :content="form" :is-drafted="isDrafted" :draft="draft" @close="emit('close')" />
</template>
