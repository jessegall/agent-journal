<script setup lang="ts">
import { ref } from "vue";

/**
 * A note that opens.
 */
const isOpen = ref(false);
defineProps<{ text: string }>();
</script>

<template>
    <p v-if="isOpen">{{ text }}</p>
</template>
