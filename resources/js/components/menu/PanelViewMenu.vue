<script setup lang="ts">
import { showPanelViewOptions } from "@shared/panelViewOptions";
import type { ViewOption } from "@shared/useViewOption";

/**
 * The view options of the open panel beside a page, shown in the panel's menu.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    options: ViewOption[];
}>();

// ----------[ Lifecycle ]----------

showPanelViewOptions(() => props.options);
</script>

<template></template>
