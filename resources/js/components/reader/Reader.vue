<script setup lang="ts">
/**
 * A record's reader: a line above its title, its title with its actions beside it, a line under it, and its content.
 */
defineProps<{ title: string; abstract?: string }>();
</script>

<template>
    <article data-reader class="flex max-w-190 flex-col">
        <header class="px-5.5 pt-4.5">
            <template v-if="$slots.meta">
                <div class="mb-1 flex min-h-[18px] items-center gap-2 text-badge text-text-3">
                    <slot name="meta" />
                </div>
            </template>
            <div class="flex items-start gap-3">
                <h2 class="min-w-0 flex-1 text-title font-semibold text-text">{{ title }}</h2>
                <template v-if="$slots.actions">
                    <div class="flex items-center gap-2"><slot name="actions" /></div>
                </template>
            </div>
            <template v-if="abstract">
                <p class="mt-1 text-body text-text-2">{{ abstract }}</p>
            </template>
        </header>
        <div class="px-5.5 pb-4.5"><slot /></div>
    </article>
</template>
