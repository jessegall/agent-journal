<script setup lang="ts">
import { computed } from "vue";
import ChipButton from "@components/button/ChipButton.vue";
import CreationField from "@components/dialog/CreationField.vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Select from "@components/form/Select.vue";
import type { ChatAutomationChoicesData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { SEND_MESSAGE } from "../chat/sentAction";

/**
 * What an automation does, and the values it does it with: the fields of the action itself, or a text and its chat.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    choices: ChatAutomationChoicesData;
    errors: Record<string, string | undefined>;
}>();

const emit = defineEmits<{
    submit: [];
}>();

const actionKey = defineModel<string>("actionKey", { required: true });
const input = defineModel<Record<string, string>>("input", { required: true });

// ----------[ Computed ]----------

const action = computed(() => props.choices.actions.find(({ value }) => value === actionKey.value));

const destinations = computed(() => [
    { value: "", label: translate("automation.frontend.chat.this_chat") },
    ...props.choices.destinations,
]);

const textLabel = computed(() =>
    action.value?.needsText === false
        ? translate("automation.frontend.chat.note")
        : translate("automation.frontend.chat.text"),
);

// ----------[ Methods ]----------

function fill(name: string, value: unknown): void {
    input.value = { ...input.value, [name]: String(value ?? "") };
}
</script>

<template>
    <Field v-slot="{ id }" :label="translate('automation.frontend.chat.do')" :error="errors['action.key']">
        <div :id="id" role="group" class="flex flex-wrap gap-1.5">
            <ChipButton
                v-for="option in choices.actions"
                :key="option.value"
                size="lg"
                class="pointer-coarse:h-11"
                :pressed="actionKey === option.value"
                :data-automation-action="option.value"
                @click="actionKey = option.value"
            >
                {{ option.label }}
            </ChipButton>
        </div>
    </Field>
    <CreationField
        v-for="field in action?.fields ?? []"
        :key="field.name"
        :field="field"
        :options="field.options"
        :error="errors[`action.input.${field.name}`]"
        :model-value="input[field.name] ?? ''"
        @update:model-value="fill(field.name, $event)"
        @submit="emit('submit')"
    />
    <Field
        v-if="actionKey === SEND_MESSAGE"
        v-slot="{ id, invalid }"
        :label="translate('automation.frontend.chat.to')"
        :error="errors['action.input.to'] ?? errors.to"
    >
        <Select
            :id="id"
            :model-value="input.to ?? ''"
            :options="destinations"
            :placeholder="translate('automation.frontend.chat.this_chat')"
            :invalid="invalid"
            data-automation-to
            @update:model-value="fill('to', $event)"
        />
    </Field>
    <Field
        v-if="action && !action.fields.length"
        :model-value="input.text ?? ''"
        :label="textLabel"
        :error="errors.text ?? errors['action.input.text']"
        multiline
        data-automation-text
        @update:model-value="fill('text', $event)"
        @submit="emit('submit')"
    />
    <FieldNote v-if="errors['action.input']" tone="error" role="alert">{{ errors["action.input"] }}</FieldNote>
</template>
