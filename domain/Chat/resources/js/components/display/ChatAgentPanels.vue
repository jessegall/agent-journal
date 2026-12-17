<script setup lang="ts">
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatAgentMenuData } from "@generated/types/chat";
import type { ChildScreenTabData } from "@generated/types/core";

/**
 * The panels that open beside the chat, with the open one ticked.
 */

// ----------[ Setup ]----------

defineProps<{
    menu: ChatAgentMenuData;
    openKey?: string;
}>();

const emit = defineEmits<{
    openPanel: [panel: ChildScreenTabData];
}>();
</script>

<template>
    <div class="border-b border-line p-1" data-agent-panels>
        <MenuGroup :label="menu.panelsLabel">
            <template v-for="panel in menu.panels" :key="panel.key">
                <MenuItem
                    radio
                    :checked="panel.key === openKey"
                    tabindex="0"
                    :data-agent-panel="panel.key"
                    @click="emit('openPanel', panel)"
                >
                    <template #leading><Icon :name="panel.icon" :size="14" /></template>
                    {{ panel.label }}
                </MenuItem>
            </template>
        </MenuGroup>
    </div>
</template>
