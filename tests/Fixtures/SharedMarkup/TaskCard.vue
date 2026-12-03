<script setup lang="ts">
defineProps<{ title: string; meta: string; text: string }>();
</script>

<template>
    <article class="rounded-card border border-line p-4">
        <header class="flex items-center gap-2">
            <h3 class="text-body font-semibold">{{ title }}</h3>
            <span class="text-small text-text-3">{{ meta }}</span>
        </header>
        <p class="mt-2 text-small text-text-2">{{ text }} ({{ meta }})</p>
    </article>
</template>
