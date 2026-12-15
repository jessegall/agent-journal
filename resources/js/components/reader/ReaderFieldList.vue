<script setup lang="ts">
import FactList from "@components/list/FactList.vue";
import ReaderField from "@components/reader/ReaderField.vue";
import type { ReaderFieldData } from "@/generated/types/core";

/**
 * A record's labelled values in its column of facts, each term above its value.
 */

// ----------[ Setup ]----------

defineProps<{
    fields: readonly ReaderFieldData[];
}>();
</script>

<template>
    <FactList stacked>
        <template v-for="field in fields" :key="field.label">
            <ReaderField :field="field" />
        </template>
    </FactList>
</template>
