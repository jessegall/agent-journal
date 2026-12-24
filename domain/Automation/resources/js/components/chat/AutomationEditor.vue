<script setup lang="ts">
import PanelPage from "@components/panel/PanelPage.vue";
import type { ChatAutomationData, ChatAutomationsData } from "@generated/types/automation";
import { useAutomationChoices } from "../../composables/useAutomationChoices";
import type { AutomationDraft } from "./automationDraft";
import AutomationForm from "./AutomationForm.vue";

/** The form of an automation, once what it lets someone choose from is read. */

// ----------[ Setup ]----------

const props = defineProps<{
    automations: ChatAutomationsData;
    automation?: ChatAutomationData;
    draft?: AutomationDraft;
    only?: string[];
}>();

const emit = defineEmits<{
    done: [];
}>();

// ----------[ Composables ]----------

const { choices, hasFailed, read } = useAutomationChoices(() => props.automations.place);
</script>

<template>
    <PanelPage :is-loading="choices === null" :has-failed="hasFailed" @try-again="read">
        <AutomationForm
            v-if="choices"
            :automations="automations"
            :choices="choices"
            :automation="automation"
            :draft="draft"
            :only="only"
            @done="emit('done')"
        />
    </PanelPage>
</template>
