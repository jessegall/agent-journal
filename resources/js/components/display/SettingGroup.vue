<script setup lang="ts">
/**
 * Settings or other lines below each other under their title, each with a thin line below it from edge to edge.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        title?: string | null;
        line?: string | null;
    }>(),
    {
        title: null,
        line: null,
    },
);
</script>

<template>
    <section class="flex flex-col" data-setting-group-card>
        <template v-if="title">
            <h3 class="m-0 px-settings text-body font-semibold text-text" data-settings-label>{{ title }}</h3>
        </template>
        <template v-if="line">
            <p class="m-0 px-settings text-small text-text-3">{{ line }}</p>
        </template>
        <div :class="{ 'mt-1.5': title || line }"><slot /></div>
    </section>
</template>
