<script setup lang="ts">
import { computed } from "vue";
import ChipButton from "@components/button/ChipButton.vue";
import Field from "@components/form/Field.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import type { TriggerType } from "@generated/types/automation";
import type { ChatAutomationEventData, ChatAutomationPlaceData, ChatAutomationSpeakerData } from "@generated/types/chat";
import { translate } from "@shared/translate";
import { zoneChoices } from "../../timeZones";
import type { TriggerValues } from "./triggerValues";

/**
 * What an automation waits for: a time on the clock of a time zone, or a word someone in the chat says.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    speakers: ChatAutomationSpeakerData[];
    events: ChatAutomationEventData[];
    sources: ChatAutomationPlaceData[];
    canCheck: boolean;
    errors: Record<string, string | undefined>;
}>();

const trigger = defineModel<TriggerValues>({ required: true });

const TYPES: { value: TriggerType; label: string }[] = [
    { value: "time", label: translate("chat.frontend.automations.at_a_time") },
    { value: "said", label: translate("chat.frontend.automations.said") },
];

const ANYONE = "";
const ZONES = zoneChoices(trigger.value.timezone);

// ----------[ Computed ]----------

const typeError = computed(() => (trigger.value.type === "said" ? undefined : props.errors.trigger));
const phraseError = computed(() => props.errors["trigger.phrase"] ?? props.errors.trigger);

const speakerChoices = computed(() => [
    { value: ANYONE, label: translate("chat.frontend.automations.anyone") },
    ...(trigger.value.source === "" ? props.speakers : []),
]);
const sourceChoices = computed(() => [
    { value: "", label: translate("chat.frontend.automations.this_chat") },
    ...props.sources,
]);

const speaker = computed({
    get: () => trigger.value.actorId ?? ANYONE,
    set: (chosen: string) => change({ actorId: chosen === ANYONE ? null : chosen }),
});

// ----------[ Methods ]----------

function change(values: Partial<TriggerValues>): void {
    trigger.value = { ...trigger.value, ...values };
}

function chooseEvent(eventKey: string): void {
    const subject = trigger.value.eventKey === eventKey ? trigger.value.subject : null;
    change({ type: "event", eventKey, subject });
}
</script>

<template>
    <Field v-slot="{ id }" :label="translate('chat.frontend.automations.when')" :error="errors['trigger.key']">
        <div :id="id" role="group" class="flex flex-wrap gap-1.5">
            <ChipButton
                v-for="type in TYPES"
                :key="type.value"
                size="lg"
                class="pointer-coarse:h-11"
                :pressed="trigger.type === type.value"
                :data-automation-trigger="type.value"
                @click="change({ type: type.value })"
            >
                {{ type.label }}
            </ChipButton>
            <ChipButton
                v-for="event in events"
                :key="event.value"
                size="lg"
                class="pointer-coarse:h-11"
                :pressed="trigger.type === 'event' && trigger.eventKey === event.value"
                :data-automation-trigger="event.value"
                @click="chooseEvent(event.value)"
            >
                {{ event.label }}
            </ChipButton>
            <ChipButton
                v-if="canCheck"
                size="lg"
                class="pointer-coarse:h-11"
                :pressed="trigger.type === 'check'"
                data-automation-trigger="check"
                @click="change({ type: 'check' })"
            >
                {{ translate("automation.frontend.check.label") }}
            </ChipButton>
        </div>
    </Field>
    <template v-if="trigger.type === 'time'">
        <Field
            v-slot="{ id, describedBy, invalid }"
            :label="translate('chat.frontend.automations.time')"
            :error="typeError ?? errors['trigger.localTime']"
        >
            <Input
                :id="id"
                :model-value="trigger.localTime"
                type="datetime-local"
                :invalid="invalid"
                :aria-describedby="describedBy"
                data-automation-time
                @update:model-value="change({ localTime: String($event) })"
            />
        </Field>
        <Field
            v-slot="{ id, invalid }"
            :label="translate('chat.frontend.automations.zone')"
            :error="errors['trigger.timezone']"
        >
            <Select
                :id="id"
                :model-value="trigger.timezone"
                :options="ZONES"
                :search-label="translate('chat.frontend.automations.find_zone')"
                :invalid="invalid"
                @update:model-value="change({ timezone: String($event) })"
            />
        </Field>
    </template>
    <template v-if="trigger.type === 'said' || trigger.type === 'event'">
        <Field
            v-slot="{ id, invalid }"
            :label="translate('chat.frontend.automations.in')"
            :error="errors['trigger.source']"
        >
            <Select
                :id="id"
                :model-value="trigger.source"
                :options="sourceChoices"
                :placeholder="translate('chat.frontend.automations.this_chat')"
                :invalid="invalid"
                data-automation-source
                @update:model-value="change({ source: String($event), actorId: null })"
            />
        </Field>
    </template>
    <template v-if="trigger.type === 'said'">
        <Field
            :model-value="trigger.phrase"
            :label="translate('chat.frontend.automations.phrase')"
            :placeholder="translate('chat.frontend.automations.phrase_placeholder')"
            :error="phraseError"
            :maxlength="80"
            data-automation-phrase
            @update:model-value="change({ phrase: String($event) })"
        />
        <Field
            v-if="trigger.source === ''"
            v-slot="{ id, invalid }"
            :label="translate('chat.frontend.automations.said_by')"
            :error="errors['trigger.actorId']"
        >
            <Select :id="id" v-model="speaker" :options="speakerChoices" :invalid="invalid" data-automation-speaker />
        </Field>
    </template>
</template>
