<script setup lang="ts">
import ChoiceField from "@components/form/ChoiceField.vue";
import EntryField from "@components/form/EntryField.vue";
import Field from "@components/form/Field.vue";
import FileField from "@components/form/FileField.vue";
import MarkdownField from "@components/form/MarkdownField.vue";
import Select from "@components/form/Select.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import TimeField from "@components/form/TimeField.vue";
import Toggle from "@components/form/Toggle.vue";
import { FIELD_DISABLED, type CreationValue } from "@components/dialog/creationValues";
import { pageComponent } from "@layouts/pageComponents";
import { inject } from "vue";
import type { CreationFieldData } from "@/generated/types/core";

/**
 * One field of a creation form, drawn by its type.
 */

// ----------[ Setup ]----------

defineProps<{
    field: CreationFieldData;
    options: CreationFieldData["options"];
    error: string | undefined;
    isDrafting?: boolean;
}>();

const emit = defineEmits<{
    submit: [];
}>();

const value = defineModel<CreationValue>({ required: true });

// ----------[ Composables ]----------

const isDisabled = inject(FIELD_DISABLED, () => false);
</script>

<template>
    <SwitchCase :value="field.type">
        <template #choice>
            <Field
                v-slot="{ id, describedBy }"
                :label="field.label"
                :hint="field.hint"
                :error="error"
                :data-creation-field="field.name"
            >
                <Select
                    :id="id"
                    v-model="value as string"
                    :options="options"
                    :invalid="error !== undefined"
                    :aria-label="field.label"
                    :aria-describedby="describedBy"
                />
            </Field>
        </template>
        <template #toggle>
            <Field
                v-slot="{ id }"
                :label="field.label"
                :hint="field.hint"
                :error="error"
                :data-creation-field="field.name"
            >
                <Toggle
                    :id="id"
                    :label="field.label"
                    :disabled="isDisabled(field)"
                    :model-value="value === '1'"
                    @update:model-value="value = $event ? '1' : '0'"
                />
            </Field>
        </template>
        <template #choices>
            <ChoiceField
                v-model="value as string[]"
                :label="field.label"
                :options="field.options"
                :placeholder="field.placeholder ?? undefined"
                :hint="field.hint"
                :error="error"
                :data-creation-field="field.name"
            />
        </template>
        <template #entries>
            <EntryField
                v-model="value as Record<string, string>[]"
                :label="field.label"
                :columns="field.columns"
                :add-label="field.addLabel"
                :placeholder="field.placeholder ?? undefined"
                :hint="field.hint"
                :error="error"
                :data-creation-field="field.name"
            />
        </template>
        <template #markdown>
            <MarkdownField
                v-model="value as string"
                :label="field.label"
                :hint="field.hint"
                :error="error"
                :placeholder="field.placeholder ?? undefined"
                :placeholders="field.options.map((option) => ({ word: option.value, description: option.label }))"
                :data-creation-field="field.name"
                @submit="emit('submit')"
            />
        </template>
        <template #files>
            <FileField
                v-model="value as File[]"
                :label="field.label"
                :accepted="field.placeholder ?? undefined"
                :hint="field.hint"
                :error="error"
                :data-creation-field="field.name"
            />
        </template>
        <template #time>
            <TimeField
                v-model="value as string"
                :label="field.label"
                :hint="field.hint"
                :error="error"
                :data-creation-field="field.name"
            />
        </template>
        <template #component>
            <template v-if="field.component">
                <component
                    :is="pageComponent(field.component)"
                    v-model="value as string"
                    :label="field.label"
                    :hint="field.hint"
                    :error="error"
                    :placeholder="field.placeholder ?? undefined"
                    :data-creation-field="field.name"
                    @submit="emit('submit')"
                />
            </template>
        </template>
        <template #default>
            <Field
                v-model="value as string"
                :label="field.label"
                :multiline="field.type === 'multiline'"
                :is-awaited="isDrafting && value === ''"
                :secret="field.type === 'password'"
                :autocomplete="field.type === 'password' ? 'current-password' : undefined"
                :hint="field.hint"
                :error="error"
                :placeholder="field.placeholder ?? undefined"
                :data-creation-field="field.name"
                @submit="emit('submit')"
            />
        </template>
    </SwitchCase>
</template>
