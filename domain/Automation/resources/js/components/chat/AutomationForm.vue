<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import ChipButton from "@components/button/ChipButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import CreationField from "@components/dialog/CreationField.vue";
import type { CreationValue } from "@components/dialog/creationValues";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Select from "@components/form/Select.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import type {
    ChatAutomationChoicesData,
    ChatAutomationData,
    ChatAutomationsData,
} from "@generated/types/automation";
import LimitField from "../form/LimitField.vue";
import RepeatFields from "../form/RepeatFields.vue";
import { translate } from "@shared/translate";
import { ONCE, type AutomationDraft } from "./automationDraft";
import CheckFields from "./CheckFields.vue";
import TriggerFields from "./TriggerFields.vue";
import { isWholeTrigger, sentTrigger, triggerValues } from "./triggerValues";

/**
 * The one form a new automation is made with and an old one is changed with: when it runs, what it does and what it is
 * called. It keeps what was typed when it cannot be saved, also when somebody else changed the automation meanwhile.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    automations: ChatAutomationsData;
    choices: ChatAutomationChoicesData;
    automation?: ChatAutomationData;
    draft?: AutomationDraft;
    only?: string[];
}>();

const emit = defineEmits<{
    done: [];
}>();

const VERSION = props.automation?.version;
const SEND = "chat.send_message";

// ----------[ State ]----------

const form = useForm({
    trigger: {
        ...triggerValues(props.automation?.trigger),
        target: props.automation?.trigger.target ?? props.choices.checkTargets[0]?.value ?? "",
        source: props.automation?.source?.value ?? "",
        ...props.draft?.trigger,
    },
    repeat: props.automation?.trigger.repeat ?? props.draft?.repeat ?? ONCE,
    limit: props.automation?.limit ?? "none",
    actionKey: props.automation?.actionKey || props.draft?.actionKey || props.choices.actions[0]?.value || "",
    text: props.automation?.text ?? props.draft?.text ?? "",
    actionInput: { ...props.automation?.actionInput } as Record<string, CreationValue>,
    to: props.automation?.destination?.value ?? "",
    title:
        props.automation?.restricted || props.automation?.trigger.hasDefaultName
            ? ""
            : (props.automation?.title ?? props.draft?.title ?? ""),
});

// ----------[ Computed ]----------

const errors = computed<Record<string, string | undefined>>(() => form.errors);
const action = computed(() => props.choices.actions.find(({ value }) => value === form.actionKey));
const destinations = computed(() => [
    { value: "", label: translate("automation.frontend.chat.this_chat") },
    ...props.choices.destinations,
]);

const isRepeatWhole = computed(
    () =>
        (form.repeat.type !== "chosen_days" || form.repeat.days.length > 0) &&
        (form.repeat.type !== "hours" || form.repeat.hours > 0),
);

const isWhole = computed(
    () =>
        isWholeTrigger(form.trigger) &&
        (form.trigger.type !== "time" || isRepeatWhole.value) &&
        (form.trigger.type === "check" || form.title.trim() !== "") &&
        action.value !== undefined &&
        (form.text.trim() !== "" || !action.value.needsText) &&
        action.value.required.every((name) => actionValue(name).trim() !== ""),
);

const textLabel = computed(() =>
    action.value?.needsText === false
        ? translate("automation.frontend.chat.note")
        : translate("automation.frontend.chat.text"),
);

// ----------[ Methods ]----------

function actionValue(name: string): string {
    const value = form.actionInput[name];
    return typeof value === "string" ? value : "";
}

function sentInput(): Record<string, string> {
    const fields = action.value?.fields ?? [];

    if (fields.length === 0) {
        return { text: form.text, ...(form.actionKey === SEND && form.to ? { to: form.to } : {}) };
    }

    return Object.fromEntries(fields.map(({ name }) => [name, actionValue(name)]));
}

function save(): void {
    if (!isWhole.value || form.processing) return;

    form.transform((values) => ({
        title: values.title,
        place: props.automations.place,
        trigger: sentTrigger(values.trigger, values.repeat),
        limit: values.limit,
        action: { key: values.actionKey, input: sentInput() },
        version: VERSION,
    })).post(props.automation?.updateHref ?? props.automations.createHref, {
        only: props.only,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => emit("done"),
    });
}
</script>

<template>
    <form class="flex flex-col gap-4 p-4" data-automation-form @submit.prevent="save">
        <TriggerFields
            v-model="form.trigger"
            :speakers="choices.speakers"
            :events="choices.events"
            :sources="choices.sources"
            :can-check="choices.checkTargets.length > 0 || form.trigger.type === 'check'"
            :errors="errors"
        />
        <template v-if="form.trigger.type === 'check'">
            <Field
                v-model="form.title"
                :label="translate('automation.frontend.check.name')"
                :error="errors.title"
                :maxlength="120"
                data-automation-name
            />
            <CheckFields
                v-model="form.trigger"
                :targets="choices.checkTargets"
                :place="automations.place"
                :errors="errors"
            />
        </template>
        <RepeatFields
            v-if="form.trigger.type === 'time'"
            v-model="form.repeat"
            :local-time="form.trigger.localTime"
            :timezone="form.trigger.timezone"
            :errors="form.errors"
        />
        <LimitField v-model="form.limit" :error="errors.limit" />
        <Field v-slot="{ id }" :label="translate('automation.frontend.chat.do')" :error="errors['action.key']">
            <div :id="id" role="group" class="flex flex-wrap gap-1.5">
                <ChipButton
                    v-for="option in choices.actions"
                    :key="option.value"
                    size="lg"
                    class="pointer-coarse:h-11"
                    :pressed="form.actionKey === option.value"
                    :data-automation-action="option.value"
                    @click="form.actionKey = option.value"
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
            :model-value="actionValue(field.name)"
            @update:model-value="form.actionInput[field.name] = $event"
            @submit="save"
        />
        <Field
            v-if="form.actionKey === SEND"
            v-slot="{ id, invalid }"
            :label="translate('automation.frontend.chat.to')"
            :error="errors['action.input.to'] ?? errors.to"
        >
            <Select
                :id="id"
                :model-value="form.to"
                :options="destinations"
                :placeholder="translate('automation.frontend.chat.this_chat')"
                :invalid="invalid"
                data-automation-to
                @update:model-value="form.to = String($event ?? '')"
            />
        </Field>
        <Field
            v-if="!action?.fields.length"
            v-model="form.text"
            :label="textLabel"
            :error="errors.text ?? errors['action.input.text']"
            multiline
            data-automation-text
            @submit="save"
        />
        <FieldNote v-if="errors['action.input']" tone="error" role="alert">{{ errors["action.input"] }}</FieldNote>
        <Field
            v-if="form.trigger.type !== 'check'"
            v-model="form.title"
            :label="translate('automation.frontend.chat.name')"
            :placeholder="translate('automation.frontend.chat.name_placeholder')"
            :error="errors.title"
            :maxlength="120"
            data-automation-name
        />
        <template v-if="errors.form">
            <FieldNote tone="error" role="alert">{{ errors.form }}</FieldNote>
        </template>
        <StepButtons class="ml-auto">
            <GhostButton data-automation-cancel @click="emit('done')">
                {{ translate("core.frontend.words.cancel") }}
            </GhostButton>
            <PrimaryButton type="submit" :pending="form.processing" :disabled="!isWhole" data-automation-save>
                {{ translate(automation ? "core.frontend.words.save" : "automation.frontend.chat.create") }}
            </PrimaryButton>
        </StepButtons>
    </form>
</template>
