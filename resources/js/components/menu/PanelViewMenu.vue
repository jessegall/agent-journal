<script setup lang="ts">
import ViewMenu, { type ViewMenuOption } from "@components/menu/ViewMenu.vue";

/**
 * The view options of the open panel beside a page, shown in the panel's header.
 */
defineProps<{ options: ViewMenuOption[] }>();
const emit = defineEmits<{ choose: [index: number, choice: string] }>();
</script>

<template>
    <Teleport defer to="[data-panel-options]">
        <ViewMenu :options="options" data-panel-view-menu @choose="(index, choice) => emit('choose', index, choice)" />
    </Teleport>
</template>
