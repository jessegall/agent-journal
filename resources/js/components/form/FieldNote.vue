<script setup lang="ts">
/**
 * The line under a field: its hint in --text-3 or its error in --danger, read through the input's aria-describedby.
 */

// ----------[ Setup ]----------

defineProps<{
    tone: "hint" | "error";
    id?: string;
}>();
</script>

<template>
    <p :id="id" class="mt-1.25 text-small" :class="tone === 'error' ? 'text-danger-text' : 'text-text-3'"><slot /></p>
</template>
