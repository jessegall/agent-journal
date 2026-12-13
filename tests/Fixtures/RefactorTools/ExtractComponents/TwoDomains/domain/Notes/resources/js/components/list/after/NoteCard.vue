<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import DueDate from "../display/DueDate.vue";
import RecordSummary from "@components/display/RecordSummary.vue";
import type { NoteData } from "@generated/types/notes";

/**
 * A note in the list of notes.
 */
defineProps<{ note: NoteData; dueLabel: string }>();
</script>

<template>
    <RecordSummary
        :aria-label="note.title"
        :title="note.title"
        :tone="note.tone"
        :text="note.text"
        data-note-card
        @click="router.visit(note.href)"
    >
        <DueDate :label="dueLabel" :date="note.due" />
    </RecordSummary>
</template>
