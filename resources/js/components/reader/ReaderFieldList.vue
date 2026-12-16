<script setup lang="ts">
import FactList from "@components/list/FactList.vue";
import ReaderField from "@components/reader/ReaderField.vue";
import type { ReaderFieldData } from "@/generated/types/core";

/**
 * A record's labelled values in its facts, each term above its value in a column and beside it over a wide part.
 */

// ----------[ Setup ]----------

defineProps<{
    fields: readonly ReaderFieldData[];
    isWide?: boolean;
}>();
</script>

<template>
    <FactList :stacked="!isWide" :fixed-terms="isWide">
        <template v-for="field in fields" :key="field.label">
            <ReaderField :field="field" />
        </template>
    </FactList>
</template>
