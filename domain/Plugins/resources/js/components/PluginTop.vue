<script setup lang="ts">
import IconTile from "@components/icon/IconTile.vue";

/**
 * The head of a page about one plugin: its name, a line about it, and its state or switch at the end.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    meta: readonly string[];
}>();
</script>

<template>
    <div class="flex flex-wrap items-center gap-3.5 px-4 pt-5 pb-4.5 @min-[700px]:px-6" data-plugin-top>
        <IconTile icon="plug" />
        <div class="min-w-0 flex-1">
            <h1 class="m-0 text-title font-semibold wrap-anywhere text-text">
                <slot name="title">{{ title }}</slot>
            </h1>
            <p class="m-0 text-small wrap-anywhere text-text-3">{{ meta.filter(Boolean).join(" · ") }}</p>
        </div>
        <slot />
    </div>
</template>
