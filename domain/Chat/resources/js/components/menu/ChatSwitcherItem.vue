<script setup lang="ts">
import { computed } from "vue";
import { agentStateWords } from "@components/display/agentState";
import DriverMark from "@components/icon/DriverMark.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { ChatTabData } from "@generated/types/chat";
import UnreadBadge from "../display/UnreadBadge.vue";

/**
 * A chat in the list with its agent's mark, status and unread count.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    id: string;
    chat: ChatTabData;
    isCurrent: boolean;
}>();

// ----------[ Computed ]----------

const word = computed(() => {
    const state = props.chat.displayStatus;

    if (state === null || state === "idle") {
        return "";
    }

    return agentStateWords[state];
});
</script>

<template>
    <MenuItem :id="id" option :aria-current="isCurrent ? 'page' : undefined" :href="chat.href">
        <template v-if="chat.agent" #leading>
            <DriverMark :mark="chat.agent.mark" :size="12" :state="chat.displayStatus ?? undefined" />
        </template>
        <span class="truncate" :class="{ 'font-medium text-text': isCurrent }">{{ chat.label }}</span>
        <template #trailing>
            <span class="flex items-center gap-2 text-small text-text-3">
                {{ word }}
                <UnreadBadge :count="chat.count" />
            </span>
        </template>
    </MenuItem>
</template>
