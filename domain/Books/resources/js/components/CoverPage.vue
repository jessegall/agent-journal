<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import { translate } from "@shared/translate";
import type { BookCoverPageData } from "@generated/types/books";

/**
 * A page on the cover of a book: its title, its first sentence and, until it is written, how far it is, or else what is new
 * on it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    page: BookCoverPageData;
}>();

// ----------[ Computed ]----------

const isPlanned = computed(() => props.page.status === "planned");

const status = computed(() => {
    if (props.page.status === "written") return props.page.news;

    return translate(`books.frontend.status.${props.page.status}`);
});
</script>

<template>
    <Link
        :href="page.href"
        class="grid min-h-11 grid-cols-[35%_minmax(0,1fr)_auto] items-center gap-x-0 rounded-control outline-none hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus max-[760px]:grid-cols-[minmax(0,1fr)_auto]"
        data-cover-page
    >
        <span
            class="min-w-0 py-1.5 pr-4 text-[15px] leading-5.25 font-medium [overflow-wrap:anywhere]"
            :class="isPlanned ? 'text-text-3' : 'text-text'"
        >
            {{ page.title }}
        </span>
        <span class="min-w-0 truncate text-body text-text-3 max-[760px]:hidden">{{ page.line }}</span>
        <template v-if="status">
            <span class="pl-4 text-small" :class="isPlanned ? 'text-text-3' : 'text-status-working'">{{ status }}</span>
        </template>
    </Link>
</template>
