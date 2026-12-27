<script setup lang="ts">
import CountedHeading from "@components/help/CountedHeading.vue";
import ToolFieldList from "@components/help/ToolFieldList.vue";
import { translate } from "@shared/translate";
import type { ToolFieldData } from "@/generated/types/core";

/**
 * The fields a tool takes, under a heading with how many there are.
 */

// ----------[ Setup ]----------

defineProps<{
    fields: ToolFieldData[];
}>();
</script>

<template>
    <section>
        <CountedHeading
            class="h-7 text-card font-semibold"
            :title="translate('core.frontend.help.fields')"
            :count="fields.length"
        />
        <ToolFieldList :fields="fields" parent-path="" />
    </section>
</template>
