<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import { draftOnPage } from "@components/creation/guidedCreation";
import { newMethod as newSequence } from "@generated/routes/sequences";
import type { SequencesPage } from "@generated/types/sequences";
import type { PageActionData } from "@shared/CoreTypes";
import SequenceEditor from "./SequenceEditor.vue";
import SequenceReader from "./partials/SequenceReader.vue";

/**
 * The sequences as their page object lays them out, and beside them the one chosen with its steps, or the editor of a
 * new sequence or of the chosen one's steps.
 */
defineProps<SequencesPage>();

/** Build it with an agent: the agent drafts the sequence, then its editor opens with what it drafted. */
function openDialog(action: PageActionData): void {
    if (action.isDrafted) draftOnPage("sequence", newSequence.url());
}
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="selectedKey"
        :is-reader-shown="Boolean(selected || editor)" data-sequences @dialog="openDialog">
        <template v-if="editor" #reader><SequenceEditor v-bind="editor" /></template>
        <template v-else-if="selected" #reader><SequenceReader :sequence="selected" /></template>
    </ListPageLayout>
</template>
