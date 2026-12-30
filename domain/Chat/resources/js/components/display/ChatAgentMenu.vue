<script setup lang="ts">
import ComposerButton from "@components/button/ComposerButton.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Popover from "@components/menu/Popover.vue";
import type { ChatAgentMenuData, ChatAgentUsageData } from "@generated/types/chat";
import ChatAgentChoices from "./ChatAgentChoices.vue";
import ChatAgentMenuHead from "./ChatAgentMenuHead.vue";

/**
 * The chat's agent at the right below the message box, whose menu opens above it: how full it is, and what it runs on. An
 * agent in a terminal has a line in place of the choices.
 */

// ----------[ Setup ]----------

defineProps<{
    menu: ChatAgentMenuData;
    usage: ChatAgentUsageData | null;
}>();
</script>

<template>
    <template v-if="menu.agent.choices">
        <ChatAgentChoices
            :agent="menu.agent"
            :headings="menu.headings"
            :usage="usage"
            :switches="menu.switches"
            :choices="menu.agent.choices"
        />
    </template>
    <template v-else>
        <Popover :label="menu.label" align="right" side="above" :width="300" sheet-on-phone>
            <template #trigger="{ open, toggle, panelId }">
                <ComposerButton
                    :label="menu.agent.name"
                    :expanded="open"
                    :panel-id="panelId"
                    data-agent-menu-trigger
                    @click="toggle"
                >
                    <template #leading><DriverMark :mark="menu.agent.mark" :size="12" /></template>
                </ComposerButton>
            </template>
            <div data-agent-menu>
                <ChatAgentMenuHead
                    :agent="menu.agent"
                    :headings="menu.headings"
                    :usage="usage"
                    :switches="menu.switches"
                />
                <template v-if="menu.agent.settingsNote">
                    <p class="m-0 px-3 py-2.5 text-small text-text-3" data-agent-settings-note>
                        {{ menu.agent.settingsNote }}
                    </p>
                </template>
            </div>
        </Popover>
    </template>
</template>
