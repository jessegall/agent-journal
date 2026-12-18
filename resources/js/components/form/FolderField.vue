<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import PathPickerDialog from "@components/dialog/PathPickerDialog.vue";
import Field from "@components/form/Field.vue";
import { translate } from "@shared/translate";
import { useFolderPicker } from "@shared/useFolderPicker";

/**
 * A field that takes a folder of the machine: typed, or picked from its folders in a picker.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    hint?: string | null;
    placeholder?: string;
    error?: string;
}>();

const emit = defineEmits<{
    submit: [];
}>();

const value = defineModel<string>({ required: true });

// ----------[ Composables ]----------

const picker = useFolderPicker();

// ----------[ Methods ]----------

function choose(path: string): void {
    value.value = path;
    picker.close();
}
</script>

<template>
    <Field
        v-model="value"
        :label="label"
        :hint="hint"
        :error="error ?? picker.failure.value ?? undefined"
        :placeholder="placeholder"
        @submit="emit('submit')"
    >
        <template #end>
            <IconButton
                icon="folder"
                size="sm"
                haspopup="dialog"
                :label="translate('core.frontend.form.folder_field.choose_a_folder')"
                data-folder-choose
                @click="picker.open()"
            />
        </template>
    </Field>
    <PathPickerDialog
        :open="picker.isPicking.value"
        :title="translate('core.frontend.form.folder_field.choose_a_folder')"
        :root-path="picker.rootPath.value"
        :root-label="picker.rootPath.value"
        :children="picker.children.value"
        :loading-paths="picker.loadingPaths.value"
        :matches="picker.matches.value"
        :matches-label="picker.matchesLabel.value"
        :no-match-text="picker.noMatchText.value"
        :search-label="translate('core.frontend.form.folder_field.search_folders')"
        :loading-text="translate('core.frontend.form.folder_field.reading_folders')"
        :empty-text="translate('core.frontend.form.folder_field.no_folders_here')"
        :no-chosen-text="translate('core.frontend.form.folder_field.no_folder_chosen')"
        :select-label="translate('core.frontend.form.folder_field.select')"
        :cancel-label="translate('core.frontend.form.folder_field.cancel')"
        @expand="picker.expand"
        @search="picker.search"
        @select="choose"
        @close="picker.close"
    />
</template>
