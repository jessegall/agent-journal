<script setup lang="ts">
import { computed } from "vue";
import type { IconName } from "@components/icon/Icon.vue";
import type { ChatAutomationChoicesData, TriggerType } from "@generated/types/automation";
import { translate } from "@shared/translate";
import type { DraftTrigger, TriggerChange } from "../../composables/draftFields";
import CommandFields from "./CommandFields.vue";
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

// ----------[ Computed ]----------

const typeChoices = computed<{ value: string; label: string; icon: IconName }[]>(() => {
    const choices: { value: string; label: string; icon: IconName }[] = [
        { value: "time", label: translate("automation.frontend.chat.at_a_time"), icon: "clock" },
        { value: "said", label: translate("automation.frontend.chat.said"), icon: "speech" },
        ...props.choices.events.map(({ value, label, icon }) => ({ value: EVENT + value, label, icon })),
    ];

    if (offersCommand.value) {
        choices.push({ value: "check", label: translate("automation.frontend.check.label"), icon: "term" });
    }

    return choices;
});

const offersCommand = computed(() => props.choices.checkTargets.length > 0 || props.trigger.type === "check");
const isListening = computed(() => props.trigger.type === "said" || props.trigger.type === "event");

const sources = computed(() => [
    { value: HERE, label: translate("automation.frontend.chat.this_chat") },
    ...props.choices.sources,
]);

const speakers = computed(() => [
    { value: ANYONE, label: translate("automation.frontend.chat.anyone") },
    ...props.choices.speakers,
]);

const chosenType = computed({
    get: () => (props.trigger.type === "event" ? EVENT + (props.trigger.key ?? "") : (props.trigger.type ?? "")),
    set: (chosen: string) => {
        if (chosen.startsWith(EVENT)) emit("change", { type: "event", key: chosen.slice(EVENT.length), subject: null });
        else emit("change", { type: chosen as TriggerType });
    },
});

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
</script>

<template>
    <FieldLine>
        <LineChoice
            v-model="chosenType"
            :options="typeChoices"
            :label="translate('automation.frontend.chat.when')"
            data-field="trigger.type"
        />
        <template v-if="isListening">
            <LineChoice
                v-model="source"
                :options="sources"
                :joint="translate('automation.frontend.draft.joint.in')"
                :label="translate('automation.frontend.chat.in')"
                data-automation-source
            />
        </template>
        <template v-if="trigger.type === 'check'">
            <CommandFields
                :trigger="trigger"
                :targets="choices.checkTargets"
                :place="place"
                :limit="choices.limits.command"
                @change="emit('change', $event)"
                @type="emit('type', $event)"
            />
        </template>
    </FieldLine>
    <template v-if="trigger.type === 'said'">
        <FieldLine is-branch>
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
</template>
