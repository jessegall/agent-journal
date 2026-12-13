<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";

/**
 * A line that says what is being loaded, after a spinner.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <p class="flex items-center gap-2 text-small text-text-3">
        <Spinner />
        {{ text }}
    </p>
</template>
