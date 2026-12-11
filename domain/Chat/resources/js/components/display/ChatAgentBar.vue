<script setup lang="ts">
import ChatStopButton from "../button/ChatStopButton.vue";
import { computed } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { ChatAgentBarData } from "@generated/types/chat";
import ChatAgentMenu from "./ChatAgentMenu.vue";

/**
 * The bar under a chat's composer: on the left what the agent is doing now, the command it runs or that it is idle;
 * on the right the agent and its menu.
 */
const props = defineProps<{ bar: ChatAgentBarData }>();
const emit = defineEmits<{ activity: [] }>();

const tone = computed(() => (props.bar.isWorking ? "busy" : "quiet"));
</script>

<template>
    <div class="flex min-w-0 items-center justify-between gap-3 px-1" data-chat-agent-bar>
        <span class="flex min-w-0 items-center gap-2">
            <span class="min-w-0 truncate font-mono" data-running-command>
                <StateBadge :label="bar.doing" :tone="tone" />
            </span>
            <template v-if="bar.stop !== null">
                <ChatStopButton :stop="bar.stop" />
            </template>
        </span>
        <template v-if="bar.agent">
            <ChatAgentMenu
                :agent="bar.agent"
                :menu-label="bar.menuLabel"
                :open-agent-label="bar.openAgentLabel"
                :activity-label="bar.activityLabel"
                @activity="emit('activity')"
            />
        </template>
    </div>
</template>
