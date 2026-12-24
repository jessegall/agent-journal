<script setup lang="ts">
import { onUnmounted } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import type { ChatAutomationsData } from "@generated/types/automation";
import type { ChatPanelData } from "@generated/types/chat";
import { translate } from "@shared/translate";
import { openAutomationId, startDraft } from "../../openAutomation";
import AutomationRow from "../chat/AutomationRow.vue";

/**
 * What the journal does by itself in this chat: a row for each automation, and the button that starts a new one.
 */

// ----------[ Setup ]----------

defineProps<{
    panel: ChatPanelData;
    automations: ChatAutomationsData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Lifecycle ]----------

onUnmounted(() => (openAutomationId.value = null));

// ----------[ Methods ]----------

function toggle(id: string): void {
    openAutomationId.value = openAutomationId.value === id ? null : id;
}
</script>

<template>
    <template v-if="automations.items.length === 0">
        <EmptyState density="panel" icon="bolt" :title="panel.emptyNotice.title" :text="panel.emptyNotice.text" />
    </template>
    <template v-else>
        <ul class="m-0 p-0" data-chat-automations>
            <template v-for="automation in automations.items" :key="automation.id">
                <AutomationRow
                    :automation="automation"
                    :can-change="automations.canChange"
                    :is-open="openAutomationId === automation.id"
                    @toggle="toggle(automation.id)"
                />
            </template>
        </ul>
    </template>
    <template v-if="automations.canChange">
        <div class="px-4 py-3" :class="{ 'flex justify-center': automations.items.length === 0 }">
            <SecondaryButton size="touch" data-automation-new @click="startDraft(automations)">
                {{ translate("automation.frontend.chat.new") }}
            </SecondaryButton>
        </div>
    </template>
</template>
