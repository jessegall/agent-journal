<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import ScrollList from "@components/list/ScrollList.vue";
import type { InboxShowPage } from "@generated/types/inboxes";

/**
 * An inbox beside the inboxes list: its reader, its members by name, and its messages below them, read a page at a
 * time as they scroll.
 */

// ----------[ Setup ]----------

defineProps<Pick<Required<InboxShowPage>, "reader" | "members" | "messages">>();
</script>

<template>
    <RecordReader :reader="reader">
        <template #main>
            <div class="space-y-5 pt-5 pb-7">
                <TitledSection :title="members.title" :level="3" compact is-inset data-inbox-members>
                    <ReaderLines :lines="members.lines" is-inset />
                </TitledSection>
                <ScrollList prop="messages" :list="messages" />
            </div>
        </template>
    </RecordReader>
</template>
