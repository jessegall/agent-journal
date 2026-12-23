<script setup lang="ts">
import { computed } from "vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSubmenu from "@components/menu/MenuSubmenu.vue";
import { translate } from "@shared/translate";
import type { NewChatImageData } from "@generated/types/chat";

/**
 * The images a new agent can start on in place of its profile's, behind one item of the menu.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    images: NewChatImageData[];
    chosen: string;
}>();

const emit = defineEmits<{
    choose: [image: string];
}>();

// ----------[ Computed ]----------

const choices = computed(() => [
    { value: "", label: translate("chat.frontend.agent_menu.image_of_profile") },
    ...props.images,
]);

const shown = computed(() => choices.value.find((choice) => choice.value === props.chosen) ?? choices.value[0]);
</script>

<template>
    <MenuSubmenu :label="translate('chat.frontend.agent_menu.image')" :note="shown.label">
        <template v-for="choice in choices" :key="choice.value">
            <MenuItem radio :checked="choice.value === shown.value" @click="emit('choose', choice.value)">
                {{ choice.label }}
            </MenuItem>
        </template>
    </MenuSubmenu>
</template>
