<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";

/**
 * The notes of a page, with the one that is open.
 */
const props = defineProps<{ notes: string[] }>();
const emit = defineEmits<{ open: [note: string] }>();

// The note that shows its text.
const openNote = ref<string | null>(null);

function choose(note: string): void {
    openNote.value = note;
    emit("open", note);
}

const LIMIT = 5;
const PLACEHOLDER = /\{\{\s*([\w.]*)$/;
const shown = computed(() => props.notes.filter((note) => !PLACEHOLDER.test(note)).slice(0, LIMIT));
const hasMore = computed(() => props.notes.length > LIMIT);

watch(openNote, () => focusNote());
onMounted(() => focusNote());

function focusNote(): void {
    document.getElementById(openNote.value ?? "")?.focus();
}
</script>

<template>
    <p v-for="note in shown" :key="note" @click="choose(note)">{{ note }}{{ hasMore }}</p>
</template>
