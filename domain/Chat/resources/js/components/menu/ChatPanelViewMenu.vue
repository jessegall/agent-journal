<script setup lang="ts">
import ViewMenu, { type ViewMenuOption } from "@components/menu/ViewMenu.vue";

/**
 * The open panel's view options, shown in the panel header.
 */
defineProps<{ options: ViewMenuOption[] }>();
const emit = defineEmits<{ choose: [index: number, choice: string] }>();
</script>

<template>
    <Teleport defer to="[data-chat-panel-options]">
        <ViewMenu
            :options="options"
            data-chat-panel-view-menu
            @choose="(index, choice) => emit('choose', index, choice)"
        />
    </Teleport>
</template>
