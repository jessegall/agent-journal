<script setup lang="ts">
import Badge from "@components/feedback/Badge.vue";

/**
 * A record summary with its title, its tone, its text and the content it is given.
 */
defineProps<{ title: string; tone: "good" | "bad"; textClass?: string; text: string }>();
const emit = defineEmits<{ click: [event: MouseEvent] }>();
</script>

<template>
    <article class="flex flex-col gap-2 rounded-card border border-line bg-bg-2 p-4">
        <header class="flex items-center gap-2">
            <h3 class="text-body font-semibold text-text">{{ title }}</h3>
            <Badge :tone="tone" size="sm" />
            <button type="button" class="ml-auto text-small text-text-3" @click.stop="emit('click', $event)">Open</button>
        </header>
        <p class="text-small text-text-2" :class="textClass">{{ text }}</p>
        <footer class="flex gap-2 text-badge"><slot /></footer>
    </article>
</template>
