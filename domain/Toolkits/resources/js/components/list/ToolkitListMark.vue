<script setup lang="ts">
import type { ToolkitEntryListItemData } from "@generated/types/toolkits";

/**
 * The end of a toolkit's row: in how many images it is.
 */

// ----------[ Setup ]----------

defineProps<{
    item: ToolkitEntryListItemData;
}>();
</script>

<template>
    <span class="shrink-0 text-small text-text-3" data-toolkit-usage>{{ item.usage }}</span>
</template>
