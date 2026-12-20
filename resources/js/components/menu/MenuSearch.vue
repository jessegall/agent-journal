<script setup lang="ts">
import MenuSearchField from "@components/menu/MenuSearchField.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";

/**
 * The search at the top of a menu, which takes the cursor when the menu opens, except where that brings up a keyboard.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
}>();

const words = defineModel<string>({ required: true });

const TAKES_CURSOR = window.matchMedia("(pointer: fine)").matches;
</script>

<template>
    <MenuSearchField v-model="words" :autofocus="TAKES_CURSOR" v-bind="props" />
    <MenuSeparator />
</template>
