<script setup lang="ts">
import ToolField from "@components/help/ToolField.vue";
import type { ToolFieldData } from "@/generated/types/core";

/**
 * Fields of a tool below each other.
 */

// ----------[ Setup ]----------

defineProps<{
    fields: ToolFieldData[];
    parentPath: string;
}>();
</script>

<template>
    <ul class="m-0 flex list-none flex-col p-0">
        <template v-for="field in fields" :key="field.name">
            <ToolField :field="field" :parent-path="parentPath" />
        </template>
    </ul>
</template>
