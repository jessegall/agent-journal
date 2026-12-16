<script setup lang="ts">
import NameBlock from "@components/text/NameBlock.vue";
import { ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Popover from "@components/menu/Popover.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import AgentPanelItems from "./AgentPanelItems.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import type { ChatAgentBarData, ChatAgentData, ChatConversationData } from "@generated/types/chat";

/**
 * The chat's agent at the right of the bar under the composer, whose menu opens above it: the agent with its driver
 * and model and a link to its page, dropdowns of its model and effort, and the panels the page opens beside the chat.
 */

// ----------[ Setup ]----------

defineProps<{
    agent: ChatAgentData;
    bar: ChatAgentBarData;
    panels: ChatConversationData["panels"];
}>();

const emit = defineEmits<{
    panel: [key: string];
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Methods ]----------

function showPanel(key: string): void {
    isOpen.value = false;
    emit("panel", key);
}
</script>

<template>
    <Popover v-model:open="isOpen" :label="bar.menuLabel" side="above" align="right" :width="300">
        <template #trigger="{ open, toggle }">
            <GhostButton
                size="small"
                aria-haspopup="dialog"
                :aria-expanded="open"
                data-agent-menu-trigger
                @click="toggle"
            >
                <DriverMark :mark="agent.mark" :size="12" />
                <span class="truncate">{{ agent.name }}</span>
            </GhostButton>
        </template>
        <div class="flex flex-col" data-agent-menu>
            <div class="flex items-center gap-2 border-b border-line px-3 py-2.5">
                <DriverMark :mark="agent.mark" :size="16" />
                <NameBlock>
                    <template #title>
                        <b class="text-body font-medium">{{ agent.name }}</b>
                    </template>
                    <template #subline>{{ agent.line }}</template>
                </NameBlock>
                <ItemMenuButton :mark="agent.contextMenu" :subject="agent.name" />
                <IconButton icon="arrow" :label="bar.openAgentLabel" size="sm" :href="agent.href" data-agent-open />
            </div>
            <template v-if="agent.settings.length > 0">
                <div class="flex flex-col border-b border-line px-3 py-1" data-agent-settings>
                    <template v-for="setting in agent.settings" :key="setting.title">
                        <ReaderSettingSelect :setting="setting" />
                    </template>
                </div>
            </template>
            <template v-if="panels.length > 0">
                <AgentPanelItems :panels="panels" @show-panel="showPanel" />
            </template>
        </div>
    </Popover>
</template>
