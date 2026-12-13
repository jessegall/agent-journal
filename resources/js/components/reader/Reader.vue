<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";

/**
 * A record's reader: a line above its title, its title with its actions beside it, a line under it, and its content,
 * which brings its own padding. One that `fills` takes the whole height and width, for content that scrolls by itself.
 * `back` leads to the list the record came from, where that list is hidden.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    abstract?: string;
    fills?: boolean;
    back?: { href: string; label: string };
}>();
</script>

<template>
    <article data-reader class="flex flex-col" :class="fills ? 'h-full' : 'max-w-190'">
        <header class="flex-none" :class="fills ? 'border-b border-line px-4 py-2.5' : 'px-5.5 pt-4.5'">
            <template v-if="$slots.meta">
                <div class="mb-1 flex min-h-[18px] items-center gap-2 text-badge text-text-3">
                    <slot name="meta" />
                </div>
            </template>
            <div class="flex items-center gap-3">
                <template v-if="back">
                    <IconButton icon="back" :label="back.label" :href="back.href" data-reader-back />
                </template>
                <div class="min-w-40 flex-1">
                    <h2 class="truncate text-title font-semibold text-text">{{ title }}</h2>
                    <template v-if="abstract">
                        <p class="mt-1 text-body text-text-2">{{ abstract }}</p>
                    </template>
                </div>
                <template v-if="$slots.actions">
                    <div class="flex min-w-0 flex-wrap items-center justify-end gap-2"><slot name="actions" /></div>
                </template>
            </div>
        </header>
        <slot />
    </article>
</template>
