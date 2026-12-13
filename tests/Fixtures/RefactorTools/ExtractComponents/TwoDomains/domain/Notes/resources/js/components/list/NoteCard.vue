<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import DueDate from "../display/DueDate.vue";
import Badge from "@components/feedback/Badge.vue";
import type { NoteData } from "@generated/types/notes";

/**
 * A note in the list of notes.
 */
defineProps<{ note: NoteData; dueLabel: string }>();
</script>

<template>
    <article
        class="flex flex-col gap-2 rounded-card border border-line bg-bg-2 p-4"
        :aria-label="note.title"
        data-note-card
    >
        <header class="flex items-center gap-2">
            <h3 class="text-body font-semibold text-text">{{ note.title }}</h3>
            <Badge :tone="note.tone" size="sm" />
            <button type="button" class="ml-auto text-small text-text-3" @click.stop="router.visit(note.href)">Open</button>
        </header>
        <p class="text-small text-text-2">{{ note.text }}</p>
        <footer class="flex gap-2 text-badge">
            <DueDate :label="dueLabel" :date="note.due" />
        </footer>
    </article>
</template>
