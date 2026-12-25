<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import { BOOK_COLUMNS } from "../bookColumns";

/**
 * One line of the list of books in its columns, which opens the book; on a phone the title over one line of facts.
 */

// ----------[ Setup ]----------

defineProps<{
    href: string;
    icon: IconName;
    title: string;
    line: string | null;
    phoneLine: string | null;
}>();

defineSlots<{
    pages(): unknown;
    project?(): unknown;
    writer?(): unknown;
    end(): unknown;
}>();
</script>

<template>
    <Link
        :href="href"
        class="h-17 rounded-field text-body text-text-2 hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus @min-[860px]:h-16"
        :class="BOOK_COLUMNS"
        data-book-line
    >
        <span class="grid size-8 flex-none place-items-center rounded-control bg-chip text-text-2">
            <Icon :name="icon" :size="16" />
        </span>
        <span class="min-w-0">
            <span class="block truncate text-empty leading-5 font-medium text-text">{{ title }}</span>
            <span class="hidden truncate text-text-3 @min-[860px]:block">{{ line }}</span>
            <span class="block truncate text-text-3 @min-[860px]:hidden">{{ phoneLine }}</span>
        </span>
        <span class="truncate tabular-nums @max-[860px]:hidden"><slot name="pages" /></span>
        <span class="truncate @max-[860px]:hidden"><slot name="project" /></span>
        <span class="min-w-0 truncate @max-[860px]:hidden"><slot name="writer" /></span>
        <span class="text-right whitespace-nowrap text-text-3 tabular-nums"><slot name="end" /></span>
    </Link>
</template>
