<script setup lang="ts">
import { computed } from "vue";
import { hasFactsIn } from "@components/reader/readerFacts";
import FactList from "@components/list/FactList.vue";
import FactItem from "@components/list/FactItem.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import RichText from "@components/text/RichText.vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import TitledSection from "@components/display/TitledSection.vue";
import ReaderField from "@components/reader/ReaderField.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import type { RecordReaderData } from "@/generated/types/core";

/**
 * What a record says: its state and fields, its text and its sections.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
}>();

// ----------[ Computed ]----------

const hasFacts = computed(() => hasFactsIn(props.reader));

const bodyCase = computed(() => {
    if (props.reader.textBlocks.length > 0) return "blocks";
    if (props.reader.bodyHtml) return "html";

    return props.reader.body ? "text" : "none";
});
</script>

<template>
    <div class="space-y-5 px-5.5 pt-3 pb-4.5">
        <template v-if="hasFacts">
            <FactList>
                <template v-if="reader.state">
                    <FactItem term="State"><StateBadge v-bind="reader.state" /></FactItem>
                </template>
                <template v-for="field in reader.fields" :key="field.label">
                    <ReaderField :field="field" />
                </template>
            </FactList>
        </template>
        <SwitchCase :value="bodyCase">
            <template #blocks>
                <div data-reader-body><TextBlocks :blocks="reader.textBlocks" /></div>
            </template>
            <template #html>
                <RichText class="text-body" :html="reader.bodyHtml!" data-reader-body />
            </template>
            <template #text>
                <p class="whitespace-pre-wrap text-body text-text" v-text="reader.body" />
            </template>
        </SwitchCase>
        <template v-for="section in reader.sections" :key="section.title">
            <TitledSection :title="section.title" :level="3" compact>
                <ReaderLines :lines="section.lines" />
            </TitledSection>
        </template>
    </div>
</template>
