<script setup lang="ts">
/**
 * Settings or other rows in one bordered card, under a title when it has one.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        title?: string;
    }>(),
    {
        title: undefined,
    },
);
</script>

<template>
    <section class="flex flex-col gap-2" data-setting-group-card>
        <template v-if="title">
            <h3 class="px-0.5 text-small font-semibold text-text-2" data-settings-label>{{ title }}</h3>
        </template>
        <div class="overflow-hidden rounded-card border border-line">
            <slot />
        </div>
    </section>
</template>
