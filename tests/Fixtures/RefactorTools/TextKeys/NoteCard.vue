<script setup lang="ts" generic="TNote extends string | number">
import { computed } from "vue";

// The state of the note in words.
const state = computed(() => (props.isSaved ? "saved" : "Not saved yet"));
</script>

<template>
    <article class="flex items-center" :title="title">
        <h2>Note {{ note.number }}</h2>
        <button aria-label="Close" :class="`border-line ${tone} text-small`">{{ state }}</button>
    </article>
</template>
