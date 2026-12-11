<script setup lang="ts">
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
    <div class="-mt-1 flex min-w-0 items-center justify-between gap-3 px-1 pb-1" data-chat-agent-bar>
        <span class="min-w-0 truncate font-mono" data-running-command>
            <StateBadge :label="bar.doing" :tone="tone" />
        </span>
        <template v-if="bar.agent">
            <ChatAgentMenu
                :agent="bar.agent"
                :menu-label="bar.menuLabel"
                :open-agent-label="bar.openAgentLabel"
                :activity-label="bar.activityLabel"
                :model-label="bar.modelLabel"
                :effort-label="bar.effortLabel"
                @activity="emit('activity')"
            />
        </template>
    </div>
</template>
