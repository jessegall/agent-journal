<script setup lang="ts">
import { computed } from "vue";
import { agentStateWords } from "@components/display/agentState";
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { ChatTabData } from "@generated/types/chat";
import UnreadBadge from "../display/UnreadBadge.vue";

/**
 * One chat in the list of chats: its agent's mark, its name, a word for what it is doing, its unread count and a tick when
 * it is the open chat.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    id: string;
    chat: ChatTabData;
    isCurrent: boolean;
}>();

// ----------[ Computed ]----------

const state = computed(() => (props.chat.isWaiting ? "waiting" : props.chat.agent?.status));

const word = computed(() => {
    if (state.value === undefined || state.value === "idle") {
        return "";
    }

    return agentStateWords[state.value];
});
</script>

<template>
    <MenuItem :id="id" option :href="chat.href">
        <template v-if="chat.agent" #leading>
            <DriverMark :mark="chat.agent.mark" :size="12" :state="state" />
        </template>
        <span class="truncate" :class="{ 'font-medium': isCurrent }">{{ chat.label }}</span>
        <template #trailing>
            <span class="flex items-center gap-2 text-small text-text-3">
                {{ word }}
                <UnreadBadge :count="chat.count" />
                <template v-if="isCurrent">
                    <Icon name="tick" size="md" class="text-text" />
                </template>
            </span>
        </template>
    </MenuItem>
</template>
