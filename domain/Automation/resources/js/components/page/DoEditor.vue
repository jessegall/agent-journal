<script setup lang="ts">
import { computed, ref } from "vue";
import type { ChatAutomationChoicesData, ChatAutomationData } from "@generated/types/automation";
import type { AutomationValues } from "../../composables/useAutomationChange";
import { isWholeAction, sentInput } from "../chat/sentAction";
import ActionFields from "../form/ActionFields.vue";
import FactEditor from "./FactEditor.vue";

/**
 * What an automation does, changed on its page.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    automation: ChatAutomationData;
    choices: ChatAutomationChoicesData;
    errors: Record<string, string | undefined>;
    isSaving: boolean;
}>();

const emit = defineEmits<{
    save: [values: Partial<AutomationValues>];
    cancel: [];
}>();

// ----------[ State ]----------

const actionKey = ref(props.automation.actionKey);
const input = ref<Record<string, string>>({ ...props.automation.actionInput });

// ----------[ Computed ]----------

const action = computed(() => props.choices.actions.find(({ value }) => value === actionKey.value));

// ----------[ Methods ]----------

function save(): void {
    if (!isWholeAction(action.value, input.value)) return;

    emit("save", { action: { key: actionKey.value, input: sentInput(action.value, input.value) } });
}
</script>

<template>
    <FactEditor
        :can-save="isWholeAction(action, input)"
        :is-saving="isSaving"
        :error="errors.form"
        @save="save"
        @cancel="emit('cancel')"
    >
        <ActionFields
            v-model:action-key="actionKey"
            v-model:input="input"
            :choices="choices"
            :errors="errors"
            @submit="save"
        />
    </FactEditor>
</template>
