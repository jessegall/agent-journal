<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import DetailsMenu from "@components/reader/DetailsMenu.vue";
import ReaderFieldList from "@components/reader/ReaderFieldList.vue";
import ReaderPartSection from "@components/reader/ReaderPartSection.vue";
import ReaderPill from "@components/reader/ReaderPill.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import TextOutline from "@components/reader/TextOutline.vue";
import { translate } from "@shared/translate";
import type { RecordReaderData } from "@/generated/types/core";

/**
 * The facts of a record: whose it is, its outline, its settings, its fields and its fact sections, in a slim column under
 * a line with the menu of its place, or over the whole width.
 */

// ----------[ Setup ]----------

defineProps<{
    reader: RecordReaderData;
    isWide?: boolean;
}>();
</script>

<template>
    <div
        :class="isWide ? 'flex flex-col gap-4.5 pt-1 pb-5' : 'sticky top-0 flex flex-col gap-6.5 pt-5 pb-7'"
        data-reader-facts-content
    >
        <template v-if="!isWide">
            <TitledSection :title="translate('core.frontend.words.details')" :level="3" compact is-inset class="-mb-5">
                <template #aside><DetailsMenu class="-my-0.75 -mr-2" /></template>
            </TitledSection>
        </template>
        <template v-if="reader.textPart">
            <ReaderPartSection :part="reader.textPart" />
        </template>
        <template v-if="reader.pills.length > 0">
            <div class="flex flex-col px-4" data-reader-pills>
                <template v-for="pill in reader.pills" :key="pill.title">
                    <ReaderPill :pill="pill" is-line />
                </template>
            </div>
        </template>
        <template v-if="reader.outline">
            <TextOutline :outline="reader.outline" />
        </template>
        <template v-if="reader.settings.length > 0">
            <div class="flex flex-col px-4" data-reader-settings>
                <template v-for="setting in reader.settings" :key="setting.title">
                    <ReaderSettingSelect :setting="setting" />
                </template>
            </div>
        </template>
        <template v-if="reader.fields.length > 0">
            <div class="px-6">
                <ReaderFieldList :fields="reader.fields" :is-wide="isWide" />
            </div>
        </template>
        <template v-for="section in reader.factSections" :key="section.title">
            <TitledSection :title="section.title" :level="3" :count="section.count" compact is-inset>
                <ReaderLines :lines="section.lines" is-inset />
            </TitledSection>
        </template>
    </div>
</template>
