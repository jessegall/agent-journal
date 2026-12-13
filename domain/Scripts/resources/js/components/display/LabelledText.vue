<script setup lang="ts">
/**
 * A text after the label that says what it is.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    text: string;
}>();
</script>

<template>
    <p class="break-words">
        <span class="text-text-3">{{ label }}</span>
        {{ text }}
    </p>
</template>
