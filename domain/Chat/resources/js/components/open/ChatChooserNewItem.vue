<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import ListBoxOption from "@components/list/ListBoxOption.vue";

/**
 * The last line of the list to open a chat from, which starts a new chat on its own page.
 */

// ----------[ Setup ]----------

defineProps<{
    id: string;
    label: string;
}>();

const emit = defineEmits<{
    choose: [];
}>();
</script>

<template>
    <ListBoxOption :id="id" is-dashed @choose="emit('choose')">
        <template #mark><Icon name="plus" size="sm" /></template>
        <span class="block truncate text-body font-medium text-text" v-text="label" />
    </ListBoxOption>
</template>
