<script setup lang="ts">
import { computed, ref } from "vue";
import type { ChatAutomationChoicesData, ChatAutomationData } from "@generated/types/automation";
import { merged, type DraftTrigger, type TriggerChange } from "../../composables/draftFields";
import type { AutomationValues } from "../../composables/useAutomationChange";
import { isWholeTrigger, sentTrigger, triggerFieldsOf } from "../chat/sentTrigger";
import WhenFields from "../fields/WhenFields.vue";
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

const trigger = ref<DraftTrigger>(triggerFieldsOf(props.automation));

// ----------[ Computed ]----------

const error = computed(() => Object.values(props.errors).find((text) => text !== undefined));

// ----------[ Methods ]----------

function change(changed: TriggerChange): void {
    trigger.value = merged(trigger.value, changed);
}
</script>

<template>
    <FactEditor
        :can-save="isWholeTrigger(trigger)"
        :is-saving="isSaving"
        :error="error"
        @save="emit('save', { trigger: sentTrigger(trigger) })"
        @cancel="emit('cancel')"
    >
        <WhenFields :trigger="trigger" :choices="choices" :place="place" @change="change" @type="change" />
    </FactEditor>
</template>
