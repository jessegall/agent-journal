<script setup lang="ts">
import { computed } from "vue";
import { hasFactsIn } from "@components/reader/readerFacts";
import ReaderColumns from "@components/layout/ReaderColumns.vue";
import TextOutline from "@components/reader/TextOutline.vue";
import TitledSection from "@components/display/TitledSection.vue";
import ReaderFieldList from "@components/reader/ReaderFieldList.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import ReaderMainContent from "@components/reader/ReaderMainContent.vue";
import type { RecordReaderData } from "@/generated/types/core";

/**
 * What a record says, in two columns: what is wrong with it, its text and its sections when it has any, and what its
 * page adds in the slot, which brings its own padding, in the main column; its outline, fields and fact sections in the column beside it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
}>();

// ----------[ Computed ]----------

const hasFacts = computed(() => hasFactsIn(props.reader));

const hasContent = computed(
    () =>
        props.reader.notices.length > 0 ||
        props.reader.sections.length > 0 ||
        props.reader.textBlocks.length > 0 ||
        Boolean(props.reader.bodyHtml) ||
        Boolean(props.reader.body),
);
</script>

<template>
    <ReaderColumns>
        <template v-if="hasContent">
            <ReaderMainContent :reader="reader" />
        </template>
        <slot />
        <template v-if="hasFacts" #facts>
            <div
                class="flex flex-col gap-4.5 py-3.5 @3xl:gap-6.5 @3xl:pt-5 @3xl:pb-7"
                data-reader-facts-content
            >
                <template v-if="reader.outline">
                    <TextOutline :outline="reader.outline" />
                </template>
                <template v-if="reader.settings.length > 0">
                    <div class="flex flex-col px-4 @3xl:px-6" data-reader-settings>
                        <template v-for="setting in reader.settings" :key="setting.title">
                            <ReaderSettingSelect :setting="setting" />
                        </template>
                    </div>
                </template>
                <template v-if="reader.fields.length > 0">
                    <div class="px-4 @3xl:px-6"><ReaderFieldList :fields="reader.fields" /></div>
                </template>
                <template v-for="section in reader.factSections" :key="section.title">
                    <TitledSection :title="section.title" :level="3" :count="section.count" compact is-inset>
                        <ReaderLines :lines="section.lines" is-inset />
                    </TitledSection>
                </template>
            </div>
        </template>
    </ReaderColumns>
</template>
