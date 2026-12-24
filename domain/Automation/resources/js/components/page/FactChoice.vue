<script setup lang="ts" generic="Value extends string">
import { computed } from "vue";
import type { SelectChoice } from "@components/form/Select.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { FACT_VALUE } from "./factValue";

/**
 * A value of an automation out of a few, as plain words that open a menu of the choices.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    options: readonly SelectChoice<Value>[];
}>();

const value = defineModel<Value>({ required: true });

// ----------[ Computed ]----------

const chosenLabel = computed(() => props.options.find((option) => option.value === value.value)?.label ?? "");
</script>

<template>
    <Menu :label="label" :trigger-class="FACT_VALUE" align="left" :width="200">
        <template #trigger>{{ chosenLabel }}</template>
        <template v-for="option in options" :key="option.value">
            <MenuItem radio :checked="option.value === value" @click="value = option.value">
                {{ option.label }}
            </MenuItem>
        </template>
    </Menu>
</template>
