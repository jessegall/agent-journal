<script setup lang="ts">
import CountedHeading from "@components/help/CountedHeading.vue";
import ToolField from "@components/help/ToolField.vue";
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
        <ul class="m-0 flex list-none flex-col p-0">
            <template v-for="field in fields" :key="field.name">
                <ToolField :field="field" parent-path="" />
            </template>
        </ul>
    </section>
</template>
