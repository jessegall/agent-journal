<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { AgentMessageStateData } from "@generated/types/chat";

/**
 * The last line of a box of messages between agents: what one of them does now, and how many messages there are.
 */

// ----------[ Setup ]----------

defineProps<{
    state?: AgentMessageStateData;
    count: string | null;
}>();
</script>

<template>
    <span class="mt-[7px] flex items-center gap-1.5 text-badge" data-agent-message-foot>
        <template v-if="state">
            <template v-if="state.isWorking">
                <span class="size-1.5 flex-none rounded-full bg-current motion-safe:animate-pulse" />
            </template>
            <template v-else><Icon name="tick" :size="13" class="flex-none" /></template>
            <span class="truncate">{{ state.label }}</span>
        </template>
        <template v-if="count">
            <span class="flex-none" :class="{ 'ml-auto': state }">{{ count }}</span>
        </template>
    </span>
</template>
