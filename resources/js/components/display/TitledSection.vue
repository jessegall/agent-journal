<script setup lang="ts">
/**
 * A part of a page under its title, whose heading takes the page's inset when it is inset (its body brings its own), with how many it holds beside the title and an aside at the right end, such as a
 * filter or an action.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    level?: 2 | 3;
    compact?: boolean;
    isInset?: boolean;
    count?: number;
}>();
</script>

<template>
    <section class="flex flex-col" :class="compact ? 'gap-1' : 'gap-3'">
        <header class="flex min-h-5.5 items-center gap-2" :class="{ 'px-6': isInset }">
            <component :is="level === 3 ? 'h3' : 'h2'" class="min-w-0 font-semibold">{{ title }}</component>
            <slot name="beside" />
            <template v-if="count !== undefined">
                <span class="text-small text-text-3 tabular-nums" data-section-count>{{ count }}</span>
            </template>
            <span class="flex-1" />
            <slot name="aside" />
        </header>
        <slot />
    </section>
</template>
