<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import Popover from "@components/menu/Popover.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import GhostButton from "@components/button/GhostButton.vue";
import ChatAgentMenuHead from "./ChatAgentMenuHead.vue";
import type { ChildScreenTabData } from "@/generated/types/core";
import type { ChatAgentMenuData } from "@generated/types/chat";

/**
 * The chat's agent at the right of the chat's bar, whose menu opens below it: the agent with its driver and model and its
 * own menu, the panels that open beside the chat with the open one ticked, and dropdowns of its model and effort.
 */

// ----------[ Setup ]----------

defineProps<{
    menu: ChatAgentMenuData;
    openKey?: string;
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Methods ]----------

function openPanel(panel: ChildScreenTabData): void {
    isOpen.value = false;
    router.visit(panel.href, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <Popover v-model:open="isOpen" :label="menu.label" align="right" :width="300">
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
            <template v-if="menu.panels.length > 0">
                <div class="border-b border-line p-1" data-agent-panels>
                    <MenuGroup :label="menu.panelsLabel">
                        <template v-for="panel in menu.panels" :key="panel.key">
                            <MenuItem
                                radio
                                :checked="panel.key === openKey"
                                tabindex="0"
                                :data-agent-panel="panel.key"
                                @click="openPanel(panel)"
                            >
                                <template #leading><Icon :name="panel.icon" :size="14" /></template>
                                {{ panel.label }}
                            </MenuItem>
                        </template>
                    </MenuGroup>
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
