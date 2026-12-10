<script setup lang="ts">
defineProps<{ title: string; abstract?: string }>();
</script>

<template>
    <article data-reader class="flex max-w-190 flex-col">
        <header class="px-5.5 pt-4.5">
            <div class="min-w-0">
                <h2 class="text-title font-semibold text-text">{{ title }}</h2>
                <template v-if="abstract">
                    <p class="mt-1 text-body text-text-2">{{ abstract }}</p>
                </template>
            </div>
        </header>
        <div class="px-5.5 pb-4.5"><slot /></div>
    </article>
</template>
