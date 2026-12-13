<script setup lang="ts">
import NameBlock from "@components/Text/NameBlock.vue";
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Popover from "@components/menu/Popover.vue";
import ChatChoiceSelect from "../form/ChatChoiceSelect.vue";
import type { ChatAgentBarData, ChatAgentData, ChatConversationData } from "@generated/types/chat";

/**
 * The chat's agent at the right of the bar under the composer, whose menu opens above it: the agent with its driver
 * and model and a link to its page, dropdowns of its model and effort, and the panels the page opens beside the chat.
 */
defineProps<{
    agent: ChatAgentData;
    bar: ChatAgentBarData;
    panels: ChatConversationData["panels"];
}>();
const emit = defineEmits<{ panel: [key: string] }>();

const isOpen = ref(false);

function showPanel(key: string): void {
    isOpen.value = false;
    emit("panel", key);
}
</script>

<template>
    <Popover v-model:open="isOpen" :label="bar.menuLabel" side="above" align="right" :width="300">
        <template #trigger="{ open, toggle }">
            <Button
                variant="ghost"
                size="small"
                aria-haspopup="dialog"
                :aria-expanded="open"
                data-agent-menu-trigger
                @click="toggle"
            >
                <DriverMark :mark="agent.mark" :size="12" />
                <span class="truncate">{{ agent.name }}</span>
            </Button>
        </template>
        <div class="flex flex-col" data-agent-menu>
            <div class="flex items-center gap-2 border-b border-line px-3 py-2.5">
                <DriverMark :mark="agent.mark" :size="16" />
                <NameBlock>
                    <template #title
                        ><b class="text-body font-medium">{{ agent.name }}</b></template
                    >
                    <template #subline>{{ agent.line }}</template>
                </NameBlock>
                <IconButton icon="arrow" :label="bar.openAgentLabel" size="sm" :href="agent.href" data-agent-open />
            </div>
            <template v-if="agent.settings.length > 0">
                <div class="flex flex-col border-b border-line px-3 py-1" data-agent-settings>
                    <template v-for="setting in agent.settings" :key="setting.title">
                        <ChatChoiceSelect :setting="setting" />
                    </template>
                </div>
            </template>
            <template v-if="panels.length > 0">
                <div class="flex flex-col p-1" data-agent-panels>
                    <template v-for="panel in panels" :key="panel.key">
                        <MenuItem :data-agent-panel="panel.key" @click="showPanel(panel.key)">
                            <span class="flex items-center gap-2">
                                <Icon :name="panel.icon" size="sm" />
                                <span>{{ panel.label }}</span>
                            </span>
                        </MenuItem>
                    </template>
                </div>
            </template>
        </div>
    </Popover>
</template>
