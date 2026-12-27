<script setup lang="ts">
import { ANSWER_PATH } from "@components/help/toolCall";
import ToolFieldList from "@components/help/ToolFieldList.vue";
import { translate } from "@shared/translate";
import type { ToolAnswerData } from "@/generated/types/core";

/**
 * The fields a tool gives back, or in a word what it answers with when that has none.
 */

// ----------[ Setup ]----------

defineProps<{
    answer: ToolAnswerData;
}>();
</script>

<template>
    <section data-tool-gives-back>
        <h2 class="m-0 h-7 text-card font-semibold text-text">{{ translate("core.frontend.help.gives_back") }}</h2>
        <template v-if="answer.fields.length > 0">
            <ToolFieldList :fields="answer.fields" :parent-path="ANSWER_PATH" />
        </template>
        <template v-else>
            <p class="m-0 border-b border-line pt-3 pb-2.75 text-small leading-5 text-text-2">{{ answer.typeLabel }}</p>
        </template>
    </section>
</template>
