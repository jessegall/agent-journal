<script setup lang="ts">
/**
 * An inbox beside the inboxes list: its reader, its members by name, and its messages below them, read a page at a
 * time as they scroll.
 */
import TitledSection from "@components/display/TitledSection.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import ScrolledLines from "@components/reader/ScrolledLines.vue";
import type { InboxShowPage } from "@generated/types/inboxes";

defineProps<Pick<Required<InboxShowPage>, "reader" | "members" | "messages">>();
</script>

<template>
    <RecordReader :reader="reader">
        <TitledSection :title="members.title" :level="3" compact data-inbox-members>
            <ReaderLines :lines="members.lines" />
        </TitledSection>
        <ScrolledLines prop="messages" :list="messages" />
    </RecordReader>
</template>
