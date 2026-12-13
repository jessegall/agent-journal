<script setup lang="ts">
import ViewMenu from "@components/menu/ViewMenu.vue";
import type { ViewOption } from "@shared/useViewOption";

/**
 * The view options of the open panel beside a page, shown in the panel's header.
 */

// ----------[ Setup ]----------

defineProps<{
    options: ViewOption[];
}>();
</script>

<template>
    <Teleport defer to="[data-panel-options]">
        <ViewMenu :options="options" data-panel-view-menu @choose="(index, choice) => options[index]?.choose(choice)" />
    </Teleport>
</template>
