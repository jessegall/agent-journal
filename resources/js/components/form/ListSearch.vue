<script setup lang="ts">
import SearchField from "@components/form/SearchField.vue";

/**
 * A search field above a list, in a band with a line under it.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();

defineOptions({
    inheritAttrs: false,
});

const words = defineModel<string>({ default: "" });
</script>

<template>
    <div class="border-b border-line px-4 py-2">
        <SearchField v-model="words" inset :label="label" v-bind="$attrs" />
    </div>
</template>
