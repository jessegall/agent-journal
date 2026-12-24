<script setup lang="ts">
/**
 * A part of the page of an automation under its own small title, with how many lines it holds.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    count?: number;
}>();
</script>

<template>
    <section class="mt-5.5">
        <h2 class="m-0 flex gap-1.75 pb-2 text-body font-medium text-text">
            {{ title }}
            <template v-if="count">
                <span class="font-normal text-text-3">{{ count }}</span>
            </template>
        </h2>
        <slot />
    </section>
</template>
