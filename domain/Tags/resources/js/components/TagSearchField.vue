<script setup lang="ts">
import MenuSearchField from "@components/menu/MenuSearchField.vue";

/**
 * The framed field above a list of tags that finds one by its name. Attributes land on the input.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();

defineOptions({
    inheritAttrs: false,
});

const words = defineModel<string>({ required: true });
</script>

<template>
    <div class="rounded-field border border-border-2">
        <MenuSearchField v-model="words" :label="label" v-bind="$attrs" />
    </div>
</template>
