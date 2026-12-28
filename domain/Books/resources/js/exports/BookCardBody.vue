<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { BookCardData } from "@generated/types/books";

/**
 * What stands under the title of a book on its card: what it is about, and the pages somebody writes or that are new.
 */

// ----------[ Setup ]----------

defineProps<{
    card: BookCardData;
}>();
</script>

<template>
    <div class="flex flex-col gap-2.5 px-3 pt-0.5 pb-3" data-book-card-body>
        <template v-if="card.summary">
            <p class="m-0 truncate text-field text-text-3">{{ card.summary }}</p>
        </template>
        <template v-if="card.pages.length > 0">
            <ul class="m-0 list-none border-t border-line p-0 pt-1.5">
                <template v-for="page in card.pages" :key="page.href">
                    <li>
                        <Link
                            :href="page.href"
                            class="flex h-8 items-center justify-between gap-3 rounded-control text-body text-text hover:underline focus-visible:outline-2 focus-visible:outline-focus"
                        >
                            <span class="min-w-0 truncate">{{ page.title }}</span>
                            <span class="flex-none text-small text-status-working">{{ page.label }}</span>
                        </Link>
                    </li>
                </template>
            </ul>
        </template>
    </div>
</template>
