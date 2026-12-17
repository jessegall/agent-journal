<script setup lang="ts">
import { ref } from "vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import Popover from "@components/menu/Popover.vue";
import UsageBar from "@components/feedback/UsageBar.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import GhostButton from "@components/button/GhostButton.vue";
import ChatAgentMenuHead from "./ChatAgentMenuHead.vue";
import type { ChatAgentMenuData } from "@generated/types/chat";

/**
 * The chat's agent at the right below the message box, whose menu opens above it: the agent with its driver and model and
 * its own menu, and dropdowns of its model and effort.
 */

// ----------[ Setup ]----------

defineProps<{
    menu: ChatAgentMenuData;
}>();

// ----------[ State ]----------

const isOpen = ref(false);
</script>

<template>
    <Popover v-model:open="isOpen" :label="menu.label" align="right" side="above" :width="300">
        <template #trigger="{ open, toggle }">
            <GhostButton
                size="small"
                aria-haspopup="dialog"
                :aria-expanded="open"
                data-agent-menu-trigger
                @click="toggle"
            >
                <DriverMark :mark="menu.agent.mark" :size="12" />
                <span class="truncate">{{ menu.agent.name }}</span>
                <Icon name="chevron-down" :size="12" />
            </GhostButton>
        </template>
        <div class="flex flex-col" data-agent-menu>
            <ChatAgentMenuHead :agent="menu.agent" />
            <template v-if="menu.agent.context">
                <div class="px-3 pt-2.5 pb-1" data-agent-context>
                    <UsageBar v-bind="menu.agent.context" />
                </div>
            </template>
            <template v-if="menu.agent.settings.length > 0">
                <div class="flex flex-col px-3 py-1" data-agent-settings>
                    <template v-for="setting in menu.agent.settings" :key="setting.title">
                        <ReaderSettingSelect :setting="setting" />
                    </template>
                </div>
            </template>
            <template v-if="menu.agent.settingsNote">
                <p class="px-3 py-2.5 text-small text-text-3" data-agent-settings-note>{{ menu.agent.settingsNote }}</p>
            </template>
        </div>
    </Popover>
</template>
