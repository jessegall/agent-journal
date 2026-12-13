<script setup lang="ts">
/**
 * A code to scan with a phone, drawn from the SVG image the server made, on a white card so any theme keeps it legible.
 */

// ----------[ Setup ]----------

defineProps<{
    svg: string;
    label: string;
}>();
</script>

<template>
    <div class="inline-flex rounded-card border border-border bg-white p-3" role="img" :aria-label="label" data-qr-code>
        <div class="size-[168px] [&>svg]:size-full" v-html="svg" />
    </div>
</template>
