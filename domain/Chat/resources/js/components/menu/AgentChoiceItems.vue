<script setup lang="ts">
import { computed } from "vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import MenuSubmenu from "@components/menu/MenuSubmenu.vue";
import type { NewAgentChoiceData, NewAgentOptionData } from "@generated/types/chat";

/**
 * The options of one choice for a new agent, or none of them, behind one item of the menu. Options that say what they are
 * for show it, with what they run on, and none of them stands last.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    choice: NewAgentChoiceData;
    chosen: string;
}>();

const emit = defineEmits<{
    choose: [value: string];
}>();

const WIDE = 440;

// ----------[ Computed ]----------

const isDetailed = computed(() => props.choice.options.some((option) => Boolean(option.line)));
const none = computed(() => ({ value: "", label: props.choice.emptyLabel }) as NewAgentOptionData);
const options = computed(() =>
    isDetailed.value ? [...props.choice.options, none.value] : [none.value, ...props.choice.options],
);
const shown = computed(() => options.value.find((option) => option.value === props.chosen) ?? none.value);
</script>

<template>
    <MenuSubmenu :label="choice.label" :note="shown.label" :width="isDetailed ? WIDE : undefined">
        <template v-for="option in options" :key="option.value">
            <template v-if="isDetailed && option.value === ''">
                <MenuSeparator />
            </template>
            <MenuItem radio :checked="option.value === shown.value" @click="emit('choose', option.value)">
                <template v-if="isDetailed && option.value !== ''">
                    <span class="flex min-w-0 items-center gap-3">
                        <span class="flex min-w-0 flex-1 flex-col">
                            <span class="truncate font-medium text-text">{{ option.label }}</span>
                            <span class="truncate text-small text-text-3">{{ option.line }}</span>
                        </span>
                        <span class="flex w-32 flex-none items-center gap-1.5 text-small text-text-2">
                            <template v-if="option.mark"><DriverIcon :mark="option.mark" :size="12" /></template>
                            {{ option.note }}
                        </span>
                    </span>
                </template>
                <template v-else>{{ option.label }}</template>
            </MenuItem>
        </template>
    </MenuSubmenu>
</template>
