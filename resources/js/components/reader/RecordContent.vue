<script setup lang="ts">
import { computed } from "vue";
import { hasFactsIn } from "@components/reader/readerFacts";
import ReaderColumns from "@components/layout/ReaderColumns.vue";
import FoldedSection from "@components/display/FoldedSection.vue";
import ReaderFactRow from "@components/reader/ReaderFactRow.vue";
import ReaderFacts from "@components/reader/ReaderFacts.vue";
import RecordTitle from "@components/reader/RecordTitle.vue";
import ReaderMainContent from "@components/reader/ReaderMainContent.vue";
import type { RecordReaderData } from "@/generated/types/core";

/**
 * What a record says, in two columns: its whole title, what is wrong with it, its text and its sections when it has any, and what its
 * page adds in the slot, which brings its own padding, in the main column; its facts in the column beside it,
 * in a row under the title where there is no room for a column, or folded below it when the record says so.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
    hasTitle?: boolean;
}>();

const emit = defineEmits<{
    titleSeen: [isSeen: boolean];
}>();

// ----------[ Computed ]----------

const hasFacts = computed(() => hasFactsIn(props.reader));

const hasContent = computed(
    () =>
        props.reader.notices.length > 0 ||
        props.reader.leadingSection !== undefined ||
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
        <template v-if="hasFacts && !reader.foldedFacts">
            <ReaderFactRow :reader="reader" />
        </template>
        <template v-if="hasContent">
            <ReaderMainContent :reader="reader" />
        </template>
        <slot />
        <template v-if="hasFacts && reader.foldedFacts">
            <FoldedSection :title="reader.foldedFacts"><ReaderFacts :reader="reader" is-wide /></FoldedSection>
        </template>
        <template v-if="hasFacts && !reader.foldedFacts" #facts>
            <ReaderFacts :reader="reader" />
        </template>
    </ReaderColumns>
</template>
