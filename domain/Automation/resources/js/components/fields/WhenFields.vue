<script setup lang="ts">
import { computed, ref } from "vue";
import Icon from "@components/icon/Icon.vue";
import TriggerPicker, { type PickedTrigger } from "@components/triggers/TriggerPicker.vue";
import type { ChatAutomationChoicesData, TriggerType } from "@generated/types/automation";
import type { TriggerFormData } from "@generated/types/core";
import { translate } from "@shared/translate";
import type { DraftTrigger, TriggerChange } from "../../composables/draftFields";
import CommandFields from "./CommandFields.vue";
import ConditionFields from "./ConditionFields.vue";
import FieldLine from "./FieldLine.vue";
import LineChoice from "./LineChoice.vue";
import LineInput from "./LineInput.vue";
import TimeLines from "./TimeLines.vue";

/**
 * What an automation waits for: a time, words someone says, something that happens in a chat, or a command that fails.
 * Each value is changed where it stands.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    trigger: DraftTrigger;
    choices: ChatAutomationChoicesData;
    place: string;
}>();

const emit = defineEmits<{
    change: [trigger: TriggerChange];
    type: [trigger: TriggerChange];
}>();

const EVENT = "event:";
const ANYONE = "";
const HERE = "";

// ----------[ State ]----------

const isPicking = ref(false);

// ----------[ Computed ]----------

const offered = computed<TriggerFormData[]>(() => {
    const group = translate("automation.frontend.chat.time_and_checks");
    const own = [formOf("time", translate("automation.frontend.chat.at_a_time"), group, "clock")];

    if (offersCommand.value) own.push(formOf("check", translate("automation.frontend.check.label"), group, "term"));

    const messages = translate("core.frontend.triggers.messages");
    const said = formOf("said", translate("automation.frontend.chat.said"), messages, "speech");
    const events = props.choices.events.map((event) =>
        formOf(EVENT + event.value, event.label, event.group, event.icon),
    );

    return [...own, said, ...events];
});

const chosenForm = computed(() => offered.value.find(({ key }) => key === chosenType.value));

const offersCommand = computed(() => props.choices.checkTargets.length > 0 || props.trigger.type === "check");
const isListening = computed(() => props.trigger.type === "said" || props.trigger.type === "event");

const eventInputs = computed(() => props.choices.events.find(({ value }) => value === props.trigger.key)?.inputs ?? []);

const sources = computed(() => [
    { value: HERE, label: translate("automation.frontend.chat.this_chat") },
    ...props.choices.sources,
]);

const speakers = computed(() => [
    { value: ANYONE, label: translate("automation.frontend.chat.anyone") },
    ...props.choices.speakers,
]);

const chosenType = computed(() =>
    props.trigger.type === "event" ? EVENT + (props.trigger.key ?? "") : (props.trigger.type ?? ""),
);

const source = computed({
    get: () => props.trigger.source ?? HERE,
    set: (chosen: string) => emit("change", { source: chosen || null, actorId: null, subject: null }),
});

const speaker = computed({
    get: () => props.trigger.actorId ?? ANYONE,
    set: (chosen: string) => emit("change", { actorId: chosen || null }),
});

const phrase = computed({
    get: () => props.trigger.phrase ?? "",
    set: (words: string) => emit("type", { phrase: words || null }),
});

// ----------[ Methods ]----------

function formOf(key: string, label: string, group: string, icon: TriggerFormData["icon"]): TriggerFormData {
    return { key, label, group, icon, inputs: [] };
}

function pick({ form }: PickedTrigger): void {
    isPicking.value = false;

    if (form.key === chosenType.value) return;

    if (form.key.startsWith(EVENT))
        emit("change", { type: "event", key: form.key.slice(EVENT.length), subject: null, condition: null });
    else emit("change", { type: form.key as TriggerType });
}
</script>

<template>
    <div class="mx-3.5 my-3 rounded-xl border border-border-2 bg-raised" data-automation-when>
        <TriggerPicker v-if="isPicking" :forms="offered" @pick="pick" @close="isPicking = false" />
        <div v-else class="flex items-center gap-2.25 px-2.75 py-1">
            <Icon :name="chosenForm?.icon ?? 'clock'" class="flex-none text-text-3" />
            <button
                type="button"
                class="flex min-h-6 items-center gap-1 text-small max-sm:min-h-11"
                data-field="trigger.type"
                @click="isPicking = true"
            >
                {{ chosenForm?.label ?? translate("automation.frontend.chat.when") }}
                <Icon name="caret" :size="12" class="text-text-3" />
            </button>
        </div>
        <FieldLine v-if="isListening || trigger.type === 'check'">
            <LineChoice
                v-if="isListening"
                v-model="source"
                :options="sources"
                :joint="translate('automation.frontend.draft.joint.in')"
                :label="translate('automation.frontend.chat.in')"
                data-automation-source
            />
            <CommandFields
                v-else
                :trigger="trigger"
                :targets="choices.checkTargets"
                :place="place"
                :limit="choices.limits.command"
                @change="emit('change', $event)"
                @type="emit('type', $event)"
            />
        </FieldLine>
        <template v-if="trigger.type === 'event' && eventInputs.length > 0">
            <FieldLine>
                <ConditionFields
                    :event-key="trigger.key ?? ''"
                    :inputs="eventInputs"
                    :condition="trigger.condition ?? {}"
                    @change="emit('change', { condition: $event })"
                    @type="emit('type', { condition: $event })"
                />
            </FieldLine>
        </template>
        <template v-if="trigger.type === 'said'">
            <FieldLine>
                <LineInput
                    v-model="phrase"
                    :label="translate('automation.frontend.chat.phrase')"
                    :placeholder="translate('automation.frontend.chat.phrase')"
                    :maxlength="choices.limits.phrase"
                    class="w-37.5"
                    data-field="trigger.phrase"
                />
                <template v-if="source === HERE">
                    <LineChoice
                        v-model="speaker"
                        :options="speakers"
                        :joint="translate('automation.frontend.draft.joint.by')"
                        :label="translate('automation.frontend.chat.said_by')"
                        data-automation-speaker
                    />
                </template>
            </FieldLine>
        </template>
        <template v-if="trigger.type === 'time'">
            <TimeLines
                :trigger="trigger"
                :hours-limit="choices.limits.hours"
                @change="emit('change', $event)"
                @type="emit('type', $event)"
            />
        </template>
    </div>
</template>
