<script setup lang="ts">
/**
 * A group of choices under a small grey legend that names what is chosen.
 */
defineProps<{ legend: string }>();
</script>

<template>
    <fieldset class="flex flex-col gap-1">
        <legend class="text-small text-text-3">{{ legend }}</legend>
        <slot />
    </fieldset>
</template>
