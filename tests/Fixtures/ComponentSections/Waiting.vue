<script setup lang="ts">
import { computed, ref } from "vue";

/**
 * The words searched for.
 */
const props = defineProps<{ query: string | null }>();

const startWords = computed(() => props.query ?? "");
const words = ref(startWords.value);
</script>

<template>
    <p>{{ words }}</p>
</template>
