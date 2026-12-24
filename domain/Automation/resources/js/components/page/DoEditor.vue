<script setup lang="ts">
import { computed, ref } from "vue";
import type { ChatAutomationChoicesData, ChatAutomationData } from "@generated/types/automation";
import { merged, type ActionChange, type DraftAction } from "../../composables/draftFields";
import type { AutomationValues } from "../../composables/useAutomationChange";
import { isWholeAction, sentInput } from "../chat/sentAction";
import DoFields from "../fields/DoFields.vue";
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

const fields = ref<DraftAction>({ key: props.automation.actionKey, input: { ...props.automation.actionInput } });

// ----------[ Computed ]----------

const key = computed(() => fields.value.key ?? "");
const input = computed(() => fields.value.input ?? {});
const action = computed(() => props.choices.actions.find(({ value }) => value === key.value));
const isWhole = computed(() => isWholeAction(action.value, input.value));
const error = computed(() => Object.values(props.errors).find((text) => text !== undefined));

// ----------[ Methods ]----------

function change(changed: ActionChange): void {
    fields.value = merged(fields.value, changed);
}

function save(): void {
    if (!isWhole.value) return;

    emit("save", { action: { key: key.value, input: sentInput(action.value, input.value) } });
}
</script>

<template>
    <FactEditor :can-save="isWhole" :is-saving="isSaving" :error="error" @save="save" @cancel="emit('cancel')">
        <DoFields
            :action-key="key"
            :input="input"
            :recipient="automation.recipient ?? ''"
            :choices="choices"
            @change="change"
            @type="change"
        />
    </FactEditor>
</template>
