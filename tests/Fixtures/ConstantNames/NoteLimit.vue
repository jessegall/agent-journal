<script setup lang="ts">
import { ref } from "vue";

// ----------[ Setup ]----------

const lineLimit = 5;
const TEXT_LIMIT = 80;

// ----------[ State ]----------

const shownLines = ref(lineLimit);
</script>

<template>
    <p>{{ shownLines }}{{ TEXT_LIMIT }}</p>
</template>
