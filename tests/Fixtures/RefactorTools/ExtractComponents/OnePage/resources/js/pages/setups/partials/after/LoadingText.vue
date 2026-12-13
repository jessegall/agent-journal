<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";

/**
 * A loading text with a spinner.
 */
defineProps<{ text: string }>();
</script>

<template>
    <p class="flex items-center gap-2 text-small text-text-3">
        <Spinner />{{ text }}
    </p>
</template>
