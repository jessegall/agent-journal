<script setup lang="ts" generic="Value extends string | number">
import Select, { type SelectChoice } from "@components/form/Select.vue";
import JoinedValue from "./JoinedValue.vue";

/**
 * One value out of a list on a line of an automation, with the word that joins it to the value before it.
 */

// ----------[ Setup ]----------

defineProps<{
    options: readonly SelectChoice<Value>[];
    label: string;
    joint?: string;
    invalid?: boolean;
    isBare?: boolean;
}>();

const value = defineModel<Value>({ required: true });
</script>

<template>
    <JoinedValue :joint="joint">
        <Select
            :model-value="value"
            :options="options"
            :aria-label="label"
            :placeholder="label"
            :invalid="invalid"
            :size="isBare ? 'bare' : 'chip'"
            @update:model-value="$event === null || (value = $event)"
        />
    </JoinedValue>
</template>
