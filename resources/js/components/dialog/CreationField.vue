<script setup lang="ts">
import ChoiceField from "@components/form/ChoiceField.vue";
import Field from "@components/form/Field.vue";
import FileField from "@components/form/FileField.vue";
import Select from "@components/form/Select.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import TimeField from "@components/form/TimeField.vue";
import Toggle from "@components/form/Toggle.vue";
import type { CreationValue } from "@components/dialog/creationValues";
import { pageComponent } from "@layouts/pageComponents";
import type { CreationFieldData } from "@/generated/types/core";

/**
 * One field of a creation form, drawn by its type. A typed field can hide its label, as the only one under a title.
 */

// ----------[ Setup ]----------

defineProps<{
    field: CreationFieldData;
    options: CreationFieldData["options"];
    error: string | undefined;
    isDrafting?: boolean;
    isLabelHidden?: boolean;
}>();

const emit = defineEmits<{
    submit: [];
    search: [words: string];
}>();

const value = defineModel<CreationValue>({ required: true });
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
                    :searches-server="field.searchesServer"
                    @search="emit('search', $event)"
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
                :is-label-hidden="isLabelHidden"
                :multiline="field.type === 'multiline'"
                :rows="field.lineCount"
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
