<script setup lang="ts">
defineProps<{ title: string; meta: string; text: string }>();
</script>

<template>
    <article class="rounded-card border border-warning p-4">
        <header class="flex items-center gap-2">
            <h3 class="text-body font-semibold text-warning">{{ title }}</h3>
            <span class="text-small text-warning">{{ meta }}</span>
        </header>
        <p class="mt-2 text-small text-warning">{{ text }}</p>
    </article>
</template>
