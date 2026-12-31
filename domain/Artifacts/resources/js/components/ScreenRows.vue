<script setup lang="ts">
import type { ScreenRowData } from "@generated/types/artifacts";
import ScreenStrip from "./ScreenStrip.vue";

/**
 * Every screen of a version as a picture, in the rows the agent gave them, each row a strip of its own.
 */

// ----------[ Setup ]----------

defineProps<{
    rows: ScreenRowData[];
}>();
</script>

<template>
    <div class="flex min-w-0 flex-col gap-6" data-screen-rows>
        <template v-for="(row, number) in rows" :key="row.screens[0]?.href ?? number">
            <section class="min-w-0">
                <h2 class="m-0 text-body font-medium text-text">{{ row.title }}</h2>
                <p class="m-0 mb-2 text-body text-text-3">{{ row.note }}</p>
                <ScreenStrip :screens="row.screens" />
            </section>
        </template>
    </div>
</template>
