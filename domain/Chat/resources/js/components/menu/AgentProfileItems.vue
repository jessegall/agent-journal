<script setup lang="ts">
import { computed } from "vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSubmenu from "@components/menu/MenuSubmenu.vue";
import { translate } from "@shared/translate";
import type { NewChatProfileData } from "@generated/types/chat";

/**
 * The profiles a new agent can start with, or none, behind one item of the menu.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    profiles: NewChatProfileData[];
    chosen: string;
}>();

const emit = defineEmits<{
    choose: [profile: string];
}>();

// ----------[ Computed ]----------

const choices = computed(() => [
    { value: "", label: translate("chat.frontend.agent_menu.no_profile") },
    ...props.profiles.map(({ value, label }) => ({ value, label })),
]);

const shown = computed(() => choices.value.find((choice) => choice.value === props.chosen) ?? choices.value[0]);
</script>

<template>
    <MenuSubmenu :label="translate('chat.frontend.agent_menu.profile')" :note="shown.label">
        <template v-for="choice in choices" :key="choice.value">
            <MenuItem radio :checked="choice.value === shown.value" @click="emit('choose', choice.value)">
                {{ choice.label }}
            </MenuItem>
        </template>
    </MenuSubmenu>
</template>
