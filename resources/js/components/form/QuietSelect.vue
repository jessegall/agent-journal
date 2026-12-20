<script setup lang="ts" generic="Value extends string | number">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { SelectChoice } from "@components/form/Select.vue";

/**
 * One value out of a few, as plain words with a small arrow that open a menu of the choices. The line it ends shows the
 * same words as its label.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    options: readonly SelectChoice<Value>[];
}>();

const value = defineModel<Value>({ required: true });

const TRIGGER =
    "h-6 max-w-full gap-1 rounded-control border border-transparent pr-[5px] pl-[7px] text-field text-text hover:bg-hover in-[[role=menu]]:hover:bg-sel focus-visible:border-border-3 focus-visible:bg-bg-2 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus aria-expanded:border-border-3 aria-expanded:bg-bg-2";

// ----------[ Computed ]----------

const chosenLabel = computed(() => props.options.find((option) => option.value === value.value)?.label ?? "");
</script>

<template>
    <Menu class="-mr-1.5 min-w-0" :label="label" :trigger-class="TRIGGER" data-quiet-select>
        <template #trigger>
            <span class="truncate">{{ chosenLabel }}</span>
            <Icon name="caret" :size="12" class="text-text-3" />
        </template>
        <template v-for="option in options" :key="option.value">
            <MenuItem radio :checked="option.value === value" @click="value = option.value">
                {{ option.label }}
            </MenuItem>
        </template>
    </Menu>
</template>
