<script setup lang="ts">
/**
 * A part of a page about the public address: its title over a line, and its rows below it.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
}>();
</script>

<template>
    <section :aria-label="title">
        <header class="flex min-h-8 items-center border-b border-border pb-1.5">
            <h3 class="text-body font-semibold text-text">{{ title }}</h3>
        </header>
        <slot />
    </section>
</template>
