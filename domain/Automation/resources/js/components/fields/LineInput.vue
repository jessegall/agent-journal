<script setup lang="ts">
import Input from "@components/form/Input.vue";
import JoinedValue from "./JoinedValue.vue";

/**
 * One typed value on a line of an automation, with the word that joins it to the value before it.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    joint?: string;
    type?: "text" | "date" | "time" | "number";
    placeholder?: string;
    maxlength?: number;
}>();

defineOptions({
    inheritAttrs: false,
});

const value = defineModel<string>({ required: true });
</script>

<template>
    <JoinedValue :joint="joint">
        <Input
            v-bind="$attrs"
            v-model="value"
            bare
            :type="type ?? 'text'"
            :aria-label="label"
            :placeholder="placeholder"
            :maxlength="maxlength"
            class="h-7 rounded-button border border-border-2 bg-bg-2! px-2.5 tabular-nums hover:border-border-3 focus-visible:border-focus pointer-coarse:h-11 pointer-coarse:text-[16px]! [&::-webkit-calendar-picker-indicator]:hidden"
        />
    </JoinedValue>
</template>
