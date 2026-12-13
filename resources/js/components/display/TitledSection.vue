<script setup lang="ts">
// ----------[ Setup ]----------

defineProps<{
    title: string;
    level?: 2 | 3;
    compact?: boolean;
}>();
</script>

<template>
    <section class="flex flex-col" :class="compact ? 'gap-1' : 'gap-3'">
        <header class="flex items-start gap-2">
            <div class="flex min-w-0 flex-1 items-baseline gap-2">
                <component :is="level === 3 ? 'h3' : 'h2'" class="min-w-0 flex-1 font-medium">{{ title }}</component>
                <slot name="summary" />
            </div>
            <slot name="actions" />
        </header>
        <slot />
    </section>
</template>
