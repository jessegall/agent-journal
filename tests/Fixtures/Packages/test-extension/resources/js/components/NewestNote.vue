<script setup lang="ts">
import { computed } from "vue";
import type { NotesIndexPage } from "@generated/types/testextension";

/** The newest note, above the list. */

// ----------[ Setup ]----------

const props = defineProps<{ results: NotesIndexPage["results"] }>();

// ----------[ Computed ]----------

const newest = computed(() => props.results.items[0]);
</script>

<template>
    <p v-if="newest" class="border-brand mx-3 mt-3 border-l-[7px] pl-3" data-newest-note>{{ newest.label }}</p>
</template>
