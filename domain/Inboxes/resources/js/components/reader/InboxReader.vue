<script setup lang="ts">
/**
 * An inbox beside the inboxes list: its reader, with its messages below it, read a page at a time as they scroll.
 */
import RecordReader from "@components/reader/RecordReader.vue";
import ScrolledLines from "@components/reader/ScrolledLines.vue";
import type { InboxShowPage } from "@generated/types/inboxes";

defineProps<Pick<Required<InboxShowPage>, "reader" | "messages">>();
</script>

<template>
    <RecordReader :reader="reader">
        <ScrolledLines prop="messages" :list="messages" />
    </RecordReader>
</template>
