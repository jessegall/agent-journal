<script setup lang="ts">
/**
 * The header of a settings reader: its title, the line that says what it shows, and its actions on the right.
 */
defineProps<{ title: string; description?: string | null }>();
</script>

<template>
    <header class="flex shrink-0 items-start gap-3">
        <div class="min-w-0 flex-1">
            <h2 class="text-title font-semibold">{{ title }}</h2>
            <template v-if="description">
                <p class="text-small text-text-2">{{ description }}</p>
            </template>
        </div>
        <slot name="actions" />
    </header>
</template>
