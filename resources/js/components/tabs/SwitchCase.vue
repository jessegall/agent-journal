<script setup lang="ts" generic="TValue extends string | number | symbol">
import { computed } from "vue";

/**
 * Renders the named slot matching `value`, in place of a v-if/v-else-if chain that tests one value against
 * literals; with no matching slot the `default` slot renders, when there is one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    value: TValue;
}>();

const slots = defineSlots<Record<string, (() => unknown) | undefined>>();

// ----------[ Computed ]----------

const activeSlot = computed<string>(() => {
    const key = String(props.value);
    return slots[key] ? key : "default";
});
</script>

<template>
    <template v-if="activeSlot !== 'default'"><slot :name="activeSlot" /></template>
    <template v-else><slot name="default" /></template>
</template>
