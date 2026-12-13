<script setup lang="ts">
import MenuItem from "@components/menu/MenuItem.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatConversationData } from "@generated/types/chat";

/**
 * The panels that open beside the chat of an agent.
 */

// ----------[ Setup ]----------

defineProps<{
    panels: ChatConversationData["panels"];
}>();

const emit = defineEmits<{
    showPanel: [key: string];
}>();
</script>

<template>
    <div class="flex flex-col p-1" data-agent-panels>
        <template v-for="panel in panels" :key="panel.key">
            <MenuItem :data-agent-panel="panel.key" @click="emit('showPanel', panel.key)">
                <span class="flex items-center gap-2">
                    <Icon :name="panel.icon" size="sm" />
                    <span>{{ panel.label }}</span>
                </span>
            </MenuItem>
        </template>
    </div>
</template>
