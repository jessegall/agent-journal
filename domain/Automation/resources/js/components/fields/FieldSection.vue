<script setup lang="ts">
/**
 * A group of values of an automation under its own small title, in one card. The `side` slot stands at the end of the
 * title.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    isMarked?: boolean;
}>();
</script>

<template>
    <section class="mt-4" data-automation-section>
        <header class="mb-1 flex h-7 items-center gap-1.5 pl-px pointer-coarse:h-9">
            <h2 class="m-0 flex-1 text-field font-medium text-text-2 pointer-coarse:text-body">{{ title }}</h2>
            <slot name="side" />
        </header>
        <div
            class="rounded-xl border bg-raised transition-colors duration-(--duration-pop)"
            :class="isMarked ? 'border-text-4' : 'border-border'"
        >
            <slot />
        </div>
    </section>
</template>
