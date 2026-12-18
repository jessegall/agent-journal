<script setup lang="ts">
import Field from "@components/form/Field.vue";
import MarkdownEditor from "@components/form/MarkdownEditor.vue";
import type { MarkdownPlaceholder } from "@shared/markdownLanguage";

/**
 * A field of Markdown: its label above, the Markdown editor, and the hint and error below.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    hint?: string | null;
    placeholder?: string;
    error?: string;
    placeholders?: MarkdownPlaceholder[];
}>();

const emit = defineEmits<{
    submit: [];
}>();

const value = defineModel<string>({ required: true });
</script>

<template>
    <Field :label="label" :hint="hint" :error="error">
        <template #default="{ invalid }">
            <MarkdownEditor
                v-model="value"
                :label="label"
                :placeholder="placeholder"
                :placeholders="placeholders"
                :invalid="invalid"
                @submit="emit('submit')"
            />
        </template>
    </Field>
</template>
