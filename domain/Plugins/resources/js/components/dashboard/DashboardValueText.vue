<script setup lang="ts">
import type { DashboardValueType } from "@generated/types/plugins";
import { valueText, type DashboardValue } from "../../composables/dashboardValues";
import { splitPath } from "../../composables/findingNumbers";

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
        <span class="flex min-w-0 font-mono text-small" :title="value">
            <span class="truncate text-text-3">{{ splitPath(value).folder }}</span>
            <span class="max-w-full flex-none truncate text-text">{{ splitPath(value).name }}</span>
        </span>
    </template>
    <template v-else>{{ valueText(value, type) }}</template>
</template>
