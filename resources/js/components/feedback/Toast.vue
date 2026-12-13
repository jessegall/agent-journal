<script setup lang="ts">
/**
 * A short notice that floats over the page, such as what a form just did.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <div role="status" class="rounded-field border border-line bg-panel px-3 py-2 text-small text-text shadow-lg">
        {{ text }}
    </div>
</template>
