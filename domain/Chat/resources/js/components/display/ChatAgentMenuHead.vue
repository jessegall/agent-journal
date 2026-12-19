<script setup lang="ts">
import DriverMark from "@components/icon/DriverMark.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import NameBlock from "@components/text/NameBlock.vue";
import type { ChatAgentData } from "@generated/types/chat";

/**
 * The head of a chat's agent menu: the agent with its driver's mark, its line and its own menu.
 */

// ----------[ Setup ]----------

defineProps<{
    agent: ChatAgentData;
}>();
</script>

<template>
    <div class="flex items-center gap-2 border-b border-line px-3 py-2.5">
        <DriverMark :mark="agent.mark" :size="16" />
        <NameBlock>
            <template #title>
                <b class="text-body font-medium">{{ agent.name }}</b>
            </template>
            <template #subline>{{ agent.line }}</template>
        </NameBlock>
        <template v-if="agent.contextMenu">
            <ItemMenuButton :mark="agent.contextMenu.mark" :subject="agent.name" />
        </template>
    </div>
</template>
