<script setup lang="ts">
import { computed } from "vue";
import { useDetailsPlace } from "@components/reader/detailsPlace";
import { hasColumnIn, hasFactsIn } from "@components/reader/readerFacts";
import PageComponent from "@components/layout/PageComponent.vue";
import ReaderColumns from "@components/layout/ReaderColumns.vue";
import FoldedSection from "@components/display/FoldedSection.vue";
import ReaderFactRow from "@components/reader/ReaderFactRow.vue";
import ReaderFacts from "@components/reader/ReaderFacts.vue";
import RecordTitle from "@components/reader/RecordTitle.vue";
import ReaderMainContent from "@components/reader/ReaderMainContent.vue";
import type { RecordReaderData } from "@/generated/types/core";

/**
 * What a record says, in two columns: its whole title, what is wrong with it, its text and its sections when it has any, and what its
 * page adds in the slot, which brings its own padding, in the main column; its facts in the column beside it, in a row
 * under the title or hidden, as the viewer chose and as there is room, or folded below it when the record says so. When the page
 * brings the record's own text, that comes first, and the section a domain adds follows it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
    hasTitle?: boolean;
    isMainFirst?: boolean;
}>();

const emit = defineEmits<{
    titleSeen: [isSeen: boolean];
}>();

// ----------[ Composables ]----------

const place = useDetailsPlace();

// ----------[ Computed ]----------

const hasColumn = computed(() => hasColumnIn(props.reader));

const hasContent = computed(
    () =>
        props.reader.notices.length > 0 ||
        props.reader.leadingSection !== undefined ||
        (props.reader.sectionPart !== undefined && !props.isMainFirst) ||
        props.reader.sections.length > 0 ||
        props.reader.textBlocks.length > 0 ||
        Boolean(props.reader.bodyHtml) ||
        Boolean(props.reader.body),
);
</script>

<template>
    <ReaderColumns is-side-hidden-when-narrow>
        <template v-if="hasTitle">
            <RecordTitle :reader="reader" @seen="emit('titleSeen', $event)" />
        </template>
        <template v-if="hasColumn">
            <ReaderFactRow :reader="reader" />
        </template>
        <template v-if="hasContent">
            <ReaderMainContent :reader="reader" :is-part-left-out="isMainFirst" />
        </template>
        <slot />
        <template v-if="reader.sectionPart && isMainFirst">
            <div class="px-6 pb-7">
                <PageComponent :named="reader.sectionPart.component" :part="reader.sectionPart" :text="null" />
            </div>
        </template>
        <template v-if="reader.foldedFacts && hasFactsIn(reader)">
            <FoldedSection :title="reader.foldedFacts"><ReaderFacts :reader="reader" is-wide /></FoldedSection>
        </template>
        <template v-if="hasColumn && place === 'beside'" #facts>
            <ReaderFacts :reader="reader" />
        </template>
    </ReaderColumns>
</template>
