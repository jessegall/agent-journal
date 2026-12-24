<script setup lang="ts">
import { computed } from "vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSubmenu from "@components/menu/MenuSubmenu.vue";
import type { NewAgentChoiceData } from "@generated/types/chat";

/**
 * The options of one choice for a new agent, or none of them, behind one item of the menu.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    choice: NewAgentChoiceData;
    chosen: string;
}>();

const emit = defineEmits<{
    choose: [value: string];
}>();

// ----------[ Computed ]----------

const options = computed(() => [
    { value: "", label: props.choice.emptyLabel },
    ...props.choice.options.map(({ value, label }) => ({ value, label })),
]);

const shown = computed(() => options.value.find((option) => option.value === props.chosen) ?? options.value[0]);
</script>

<template>
    <MenuSubmenu :label="choice.label" :note="shown.label">
        <template v-for="option in options" :key="option.value">
            <MenuItem radio :checked="option.value === shown.value" @click="emit('choose', option.value)">
                {{ option.label }}
            </MenuItem>
        </template>
    </MenuSubmenu>
</template>
