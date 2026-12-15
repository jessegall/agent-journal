<script setup lang="ts">
import { computed } from "vue";
import { hasFactsIn } from "@components/reader/readerFacts";
import ReaderColumns from "@components/layout/ReaderColumns.vue";
import NoticePanel from "@components/feedback/NoticePanel.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import RichText from "@components/text/RichText.vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import TextOutline from "@components/reader/TextOutline.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import TitledSection from "@components/display/TitledSection.vue";
import ReaderFieldList from "@components/reader/ReaderFieldList.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import type { RecordReaderData } from "@/generated/types/core";

/**
 * What a record says, in two columns: what is wrong with it, its text, its sections and what its page adds in the slot,
 * which brings its own padding, in the main column; its outline, fields and fact sections in the column beside it.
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
    <ReaderColumns>
        <div class="flex flex-col gap-6.5 px-6 pt-5 pb-7" data-reader-content>
            <template v-for="notice in reader.notices" :key="notice.title">
                <NoticePanel :is-danger="notice.isDanger" :title="notice.title" :text="notice.text">
                    <template v-if="notice.action">
                        <PageActionButton :action="notice.action" />
                    </template>
                </NoticePanel>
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
                <TitledSection :title="section.title" :level="3" :count="section.count" compact>
                    <ReaderLines :lines="section.lines" />
                </TitledSection>
            </template>
        </div>
        <slot />
        <template v-if="hasFacts" #facts>
            <div
                class="flex flex-col gap-4.5 px-4 py-3.5 @3xl:gap-6.5 @3xl:px-6 @3xl:pt-5 @3xl:pb-7"
                data-reader-facts-content
            >
                <template v-if="reader.outline">
                    <TextOutline :outline="reader.outline" />
                </template>
                <template v-if="reader.fields.length > 0">
                    <ReaderFieldList :fields="reader.fields" />
                </template>
                <template v-for="section in reader.factSections" :key="section.title">
                    <TitledSection :title="section.title" :level="3" :count="section.count" compact>
                        <ReaderLines :lines="section.lines" />
                    </TitledSection>
                </template>
            </div>
        </template>
    </ReaderColumns>
</template>
