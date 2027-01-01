<script setup lang="ts">
import PathText from "@components/text/PathText.vue";
import type { DashboardValueType } from "@generated/types/plugins";
import { valueText, type DashboardValue } from "../../composables/dashboardValues";

/**
 * A value by its type; of a path the folder stands back behind the name of the file.
 */

// ----------[ Setup ]----------

defineProps<{
    value: DashboardValue;
    type: DashboardValueType;
}>();
</script>

<template>
    <template v-if="type === 'path' && typeof value === 'string'">
        <PathText class="font-mono text-small" :path="value" folder-class="text-text-3" name-class="text-text" />
    </template>
    <template v-else>{{ valueText(value, type) }}</template>
</template>
