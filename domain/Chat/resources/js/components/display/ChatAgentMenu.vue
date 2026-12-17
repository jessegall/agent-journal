<script setup lang="ts">
import NameBlock from "@components/text/NameBlock.vue";
import { ref } from "vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Popover from "@components/menu/Popover.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import type { ChatAgentBarData, ChatAgentData } from "@generated/types/chat";

/**
 * The chat's agent at the right of the bar under the composer, whose menu opens above it: the agent with its driver
 * and model and its own menu, and dropdowns of its model and effort.
 */

// ----------[ Setup ]----------

defineProps<{
    agent: ChatAgentData;
    bar: ChatAgentBarData;
}>();

// ----------[ State ]----------

const isOpen = ref(false);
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
            </div>
            <template v-if="agent.settings.length > 0">
                <div class="flex flex-col px-3 py-1" data-agent-settings>
                    <template v-for="setting in agent.settings" :key="setting.title">
                        <ReaderSettingSelect :setting="setting" />
                    </template>
                </div>
            </template>
            <template v-if="agent.settingsNote">
                <p class="px-3 py-2.5 text-small text-text-3" data-agent-settings-note>{{ agent.settingsNote }}</p>
            </template>
        </div>
    </Popover>
</template>
