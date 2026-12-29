<script setup lang="ts">
import ChoiceField from "@components/form/ChoiceField.vue";
import Field from "@components/form/Field.vue";
import FileField from "@components/form/FileField.vue";
import OptionCards from "@components/form/OptionCards.vue";
import SwitchLine from "@components/form/SwitchLine.vue";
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
    isDisabled?: boolean;
}>();

const emit = defineEmits<{
    submit: [];
    search: [words: string];
}>();

const value = defineModel<CreationValue>({ required: true });

// ----------[ Methods ]----------

function cardOf(option: CreationFieldData["options"][number]): { value: string; title: string; line: string } {
    return { value: option.value, title: option.label, line: option.note ?? "" };
}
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
        <template #cards>
            <div :data-creation-field="field.name">
                <OptionCards v-model="value as string" :label="field.label" :options="options.map(cardOf)" is-dot />
                <template v-if="error">
                    <p class="m-0 pt-1 text-small text-danger" role="alert">{{ error }}</p>
                </template>
            </div>
        </template>
        <template #switch_line>
            <div :data-creation-field="field.name">
                <SwitchLine
                    :label="field.label"
                    :disabled="isDisabled"
                    :model-value="value === '1'"
                    @update:model-value="value = $event ? '1' : '0'"
                />
                <template v-if="error">
                    <p class="m-0 pt-1 text-small text-danger" role="alert">{{ error }}</p>
                </template>
            </div>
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
