<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import ChipButton from "@components/button/ChipButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import type { RepeatData } from "@generated/types/automation";
import type { ChatAutomationData, ChatAutomationsData } from "@generated/types/chat";
import LimitField from "@domain/automation/exports/LimitField.vue";
import RepeatFields from "@domain/automation/exports/RepeatFields.vue";
import { translate } from "@shared/translate";
import { viewerZone, zoneChoices } from "../../timeZones";

/**
 * The one form a new automation is made with and an old one is changed with: when it runs, what it does and what it is
 * called. It keeps what was typed when it cannot be saved, also when somebody else changed the automation meanwhile.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    automations: ChatAutomationsData;
    automation?: ChatAutomationData;
}>();

const emit = defineEmits<{
    done: [];
}>();

const FIRST_ZONE = props.automation?.timezone ?? viewerZone();
const ZONES = zoneChoices(FIRST_ZONE);
const VERSION = props.automation?.version;

const ONCE: RepeatData = { type: "once", hours: 1, days: [], missedTimes: "only-last", until: null };

// ----------[ State ]----------

const form = useForm({
    localTime: props.automation?.localTime ?? "",
    timezone: FIRST_ZONE,
    repeat: props.automation?.repeat ?? ONCE,
    limit: props.automation?.limit ?? "none",
    actionKey: props.automation?.actionKey ?? props.automations.actions[0]?.value ?? "",
    text: props.automation?.text ?? "",
    title: props.automation?.title ?? "",
});

// ----------[ Computed ]----------

const errors = computed<Record<string, string | undefined>>(() => form.errors);
const action = computed(() => props.automations.actions.find(({ value }) => value === form.actionKey));
const timeError = computed(() => errors.value.trigger ?? errors.value["trigger.localTime"]);

const isRepeatWhole = computed(
    () =>
        (form.repeat.type !== "chosen_days" || form.repeat.days.length > 0) &&
        (form.repeat.type !== "hours" || form.repeat.hours > 0),
);

const isWhole = computed(
    () =>
        form.localTime !== "" &&
        isRepeatWhole.value &&
        form.title.trim() !== "" &&
        action.value !== undefined &&
        (form.text.trim() !== "" || !action.value.needsText),
);

const textLabel = computed(() =>
    action.value?.needsText === false
        ? translate("chat.frontend.automations.note")
        : translate("chat.frontend.automations.text"),
);

// ----------[ Methods ]----------

function save(): void {
    if (!isWhole.value || form.processing) return;

    form.transform((values) => ({
        title: values.title,
        place: props.automations.place,
        trigger: { localTime: values.localTime, timezone: values.timezone, repeat: values.repeat },
        limit: values.limit,
        action: { key: values.actionKey, input: { text: values.text } },
        version: VERSION,
    })).post(props.automation?.updateHref ?? props.automations.createHref, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => emit("done"),
    });
}
</script>

<template>
    <form class="flex flex-col gap-4 p-4" data-automation-form @submit.prevent="save">
        <Field
            v-slot="{ id, describedBy, invalid }"
            :label="translate('chat.frontend.automations.when')"
            :error="timeError"
        >
            <Input
                :id="id"
                v-model="form.localTime"
                type="datetime-local"
                :invalid="invalid"
                :aria-describedby="describedBy"
                data-automation-time
            />
        </Field>
        <Field
            v-slot="{ id, invalid }"
            :label="translate('chat.frontend.automations.zone')"
            :error="errors['trigger.timezone']"
        >
            <Select
                :id="id"
                v-model="form.timezone"
                :options="ZONES"
                :search-label="translate('chat.frontend.automations.find_zone')"
                :invalid="invalid"
            />
        </Field>
        <RepeatFields
            v-model="form.repeat"
            :local-time="form.localTime"
            :timezone="form.timezone"
            :errors="form.errors"
        />
        <LimitField v-model="form.limit" :error="errors.limit" />
        <Field v-slot="{ id }" :label="translate('chat.frontend.automations.do')" :error="errors['action.key']">
            <div :id="id" role="group" class="flex flex-wrap gap-1.5">
                <ChipButton
                    v-for="choice in automations.actions"
                    :key="choice.value"
                    size="lg"
                    class="pointer-coarse:h-11"
                    :pressed="form.actionKey === choice.value"
                    :data-automation-action="choice.value"
                    @click="form.actionKey = choice.value"
                >
                    {{ choice.label }}
                </ChipButton>
            </div>
        </Field>
        <Field
            v-model="form.text"
            :label="textLabel"
            :error="errors.text ?? errors['action.input.text']"
            multiline
            data-automation-text
            @submit="save"
        />
        <Field
            v-model="form.title"
            :label="translate('chat.frontend.automations.name')"
            :placeholder="translate('chat.frontend.automations.name_placeholder')"
            :error="errors.title"
            :maxlength="120"
            data-automation-name
        />
        <template v-if="errors.form">
            <FieldNote tone="error" role="alert">{{ errors.form }}</FieldNote>
        </template>
        <StepButtons class="ml-auto">
            <GhostButton data-automation-cancel @click="emit('done')">
                {{ translate("chat.frontend.automations.cancel") }}
            </GhostButton>
            <PrimaryButton type="submit" :pending="form.processing" :disabled="!isWhole" data-automation-save>
                {{ translate(automation ? "chat.frontend.automations.save" : "chat.frontend.automations.create") }}
            </PrimaryButton>
        </StepButtons>
    </form>
</template>
