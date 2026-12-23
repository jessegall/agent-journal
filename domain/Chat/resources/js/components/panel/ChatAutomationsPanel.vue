<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import type { ChatAutomationsData, ChatPanelData } from "@generated/types/chat";
import { translate } from "@shared/translate";
import { openAutomationId, pendingAutomationDraft } from "../../openAutomation";
import type { AutomationDraft } from "../automation/automationDraft";
import AutomationForm from "../automation/AutomationForm.vue";
import AutomationRow from "../automation/AutomationRow.vue";

/**
 * What the journal does by itself in this chat: a row for each automation, and the form that makes or changes one in the
 * place of the rows.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: ChatPanelData;
    automations: ChatAutomationsData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const edited = ref<{ id: string | null; draft?: AutomationDraft } | null>(null);
const formVersion = ref(0);

// ----------[ Computed ]----------

const editedAutomation = computed(() => props.automations.items.find(({ id }) => id === edited.value?.id));

const formTitle = computed(() =>
    edited.value?.id
        ? translate("chat.frontend.automations.edit_title")
        : translate("chat.frontend.automations.new_title"),
);

// ----------[ Watchers ]----------

watch(pendingAutomationDraft, (pending) => {
    if (pending === null || pending.place !== props.automations.place || !props.automations.canChange) return;

    openAutomationId.value = null;
    edited.value = { id: null, draft: pending.draft };
    formVersion.value++;
    pendingAutomationDraft.value = null;
}, { immediate: true });

// ----------[ Lifecycle ]----------

onUnmounted(() => (openAutomationId.value = null));

// ----------[ Methods ]----------

function toggle(id: string): void {
    openAutomationId.value = openAutomationId.value === id ? null : id;
}
</script>

<template>
    <template v-if="edited">
        <h3 class="m-0 px-4 pt-3 text-field font-medium text-text">{{ formTitle }}</h3>
        <AutomationForm
            :key="formVersion"
            :automations="automations"
            :automation="editedAutomation"
            :draft="edited.draft"
            @done="edited = null"
        />
    </template>
    <template v-else>
        <template v-if="automations.items.length === 0">
            <EmptyState density="panel" icon="bolt" :title="panel.emptyNotice.title" :text="panel.emptyNotice.text" />
        </template>
        <template v-else>
            <ul class="m-0 p-0" data-chat-automations>
                <AutomationRow
                    v-for="automation in automations.items"
                    :key="automation.id"
                    :automation="automation"
                    :can-change="automations.canChange"
                    :is-open="openAutomationId === automation.id"
                    @toggle="toggle(automation.id)"
                    @edit="edited = { id: automation.id }"
                />
            </ul>
        </template>
        <template v-if="automations.canChange">
            <div class="px-4 py-3" :class="{ 'flex justify-center': automations.items.length === 0 }">
                <SecondaryButton size="touch" data-automation-new @click="edited = { id: null }">
                    {{ translate("chat.frontend.automations.new") }}
                </SecondaryButton>
            </div>
        </template>
    </template>
</template>
