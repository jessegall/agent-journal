<script setup lang="ts">
import FactItem from "@components/list/FactItem.vue";
import ReaderFieldValue from "@components/reader/ReaderFieldValue.vue";
import type { ReaderFieldData } from "@/generated/types/core";

/**
 * One labelled value of a record among its facts.
 */

// ----------[ Setup ]----------

defineProps<{
    field: ReaderFieldData;
}>();
</script>

<template>
    <FactItem :term="field.label"><ReaderFieldValue :field="field" /></FactItem>
</template>
