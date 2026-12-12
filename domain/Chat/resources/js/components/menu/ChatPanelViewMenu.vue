<script setup lang="ts">
import Menu from "@components/menu/Menu.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * The open panel's view options in the panel header: each group a question with its choices, the chosen one ticked.
 */
export type ChatPanelViewOption = { label: string; choices: { key: string; label: string }[]; chosen: string };

defineProps<{ options: ChatPanelViewOption[] }>();
const emit = defineEmits<{ choose: [index: number, choice: string] }>();
</script>

<template>
    <Teleport defer to="[data-chat-panel-options]">
        <Menu label="View options" data-chat-panel-view-menu>
            <template #trigger><Icon name="layout" :size="14" /></template>
            <template v-for="(option, index) in options" :key="option.label">
                <div class="px-2 py-1.5">
                    <MenuGroup :label="option.label">
                        <template v-for="choice in option.choices" :key="choice.key">
                            <MenuItem radio :checked="option.chosen === choice.key" @click="emit('choose', index, choice.key)">
                                {{ choice.label }}
                            </MenuItem>
                        </template>
                    </MenuGroup>
                </div>
            </template>
        </Menu>
    </Teleport>
</template>
