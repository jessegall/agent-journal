<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { ScreenRowData } from "@generated/types/artifacts";

/**
 * Every screen of a version in the rows the agent gave them.
 */

// ----------[ Setup ]----------

defineProps<{
    rows: ScreenRowData[];
}>();
</script>

<template>
    <div class="flex flex-col gap-6">
        <template v-for="(row, number) in rows" :key="number">
            <section>
                <h2 class="m-0 text-body font-medium text-text">{{ row.title }}</h2>
                <p class="m-0 mb-2 text-body text-text-3">{{ row.note }}</p>
                <div class="flex flex-wrap gap-2">
                    <template v-for="screen in row.screens" :key="screen.href">
                        <Link
                            :href="screen.href"
                            class="flex w-60 flex-col rounded-field border border-border-1 p-3 text-body hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus"
                            data-screen-entry
                        >
                            <span class="truncate font-medium text-text">{{ screen.title }}</span>
                            <span class="truncate text-small text-text-3">{{ screen.line ?? screen.size }}</span>
                        </Link>
                    </template>
                </div>
            </section>
        </template>
    </div>
</template>
