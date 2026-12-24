<script setup lang="ts">
import { computed, ref } from "vue";
import type { ChatAutomationChoicesData, ChatAutomationData } from "@generated/types/automation";
import type { AutomationValues } from "../../composables/useAutomationChange";
import { ONCE } from "../chat/automationDraft";
import CheckFields from "../chat/CheckFields.vue";
import TriggerFields from "../chat/TriggerFields.vue";
import { isWholeTrigger, sentTrigger, triggerValues } from "../chat/triggerValues";
import RepeatFields from "../form/RepeatFields.vue";
import FactEditor from "./FactEditor.vue";

/**
 * What an automation waits for, changed on its page.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    automation: ChatAutomationData;
    choices: ChatAutomationChoicesData;
    place: string;
    errors: Record<string, string | undefined>;
    isSaving: boolean;
}>();

const emit = defineEmits<{
    save: [values: Partial<AutomationValues>];
    cancel: [];
}>();

// ----------[ State ]----------

const trigger = ref({ ...triggerValues(props.automation.trigger), source: props.automation.source?.value ?? "" });
const repeat = ref(props.automation.trigger.repeat ?? ONCE);

// ----------[ Computed ]----------

const isRepeatWhole = computed(
    () =>
        (repeat.value.type !== "chosen_days" || repeat.value.days.length > 0) &&
        (repeat.value.type !== "hours" || repeat.value.hours > 0),
);

const isWhole = computed(() => isWholeTrigger(trigger.value) && (trigger.value.type !== "time" || isRepeatWhole.value));

const shownErrors = computed(
    () => Object.fromEntries(Object.entries(props.errors).filter(([, text]) => text)) as Record<string, string>,
);
</script>

<template>
    <FactEditor
        :can-save="isWhole"
        :is-saving="isSaving"
        :error="errors.form"
        @save="emit('save', { trigger: sentTrigger(trigger, repeat) })"
        @cancel="emit('cancel')"
    >
        <TriggerFields
            v-model="trigger"
            :speakers="choices.speakers"
            :events="choices.events"
            :sources="choices.sources"
            :can-check="choices.checkTargets.length > 0 || trigger.type === 'check'"
            :errors="errors"
        />
        <CheckFields
            v-if="trigger.type === 'check'"
            v-model="trigger"
            :targets="choices.checkTargets"
            :place="place"
            :errors="errors"
        />
        <RepeatFields
            v-if="trigger.type === 'time'"
            v-model="repeat"
            :local-time="trigger.localTime"
            :timezone="trigger.timezone"
            :errors="shownErrors"
        />
    </FactEditor>
</template>
