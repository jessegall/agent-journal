<script setup lang="ts">
import CopyableText from "@components/display/CopyableText.vue";
import FactItem from "@components/list/FactItem.vue";
import type { ReaderFieldData } from "@/generated/types/core";

/**
 * One labelled value of a record, with Copy beside a value to use elsewhere.
 */

// ----------[ Setup ]----------

defineProps<{
    field: ReaderFieldData;
}>();
</script>

<template>
    <FactItem :term="field.label">
        <template v-if="field.isCopyable"><CopyableText :text="field.value" /></template>
        <template v-else>{{ field.value }}</template>
    </FactItem>
</template>
