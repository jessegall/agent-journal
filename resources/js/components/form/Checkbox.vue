<script setup lang="ts">
/**
 * A tick box in the journal's colour: on or off, or one value of a list of chosen ones.
 */

// ----------[ Setup ]----------

defineProps<{
    value?: string;
}>();

const checked = defineModel<boolean | string[]>({ required: true });
</script>

<template>
    <input v-model="checked" type="checkbox" :value="value" class="size-3.75 flex-none accent-brand" />
</template>
