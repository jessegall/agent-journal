<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { shortMoment } from "@shared/format";
import { translate } from "@shared/translate";
import type { BookFactsData } from "@generated/types/books";
import BookWriter from "./BookWriter.vue";

/**
 * The line of facts on the cover of a book: its project, how far it is, who writes it and when it changed last.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    facts: BookFactsData;
}>();

// ----------[ Computed ]----------

const pages = computed(() =>
    translate(
        props.facts.writtenCount === props.facts.pageCount
            ? "books.frontend.cover.all_pages"
            : "books.frontend.cover.pages",
        { count: props.facts.pageCount, written: props.facts.writtenCount },
    ),
);
</script>

<template>
    <div class="flex flex-wrap items-center gap-x-5.5 gap-y-2 text-body text-text-2" data-cover-facts>
        <template v-if="facts.project">
            <span class="inline-flex items-center gap-2"><Icon name="folder" :size="14" />{{ facts.project }}</span>
        </template>
        <span class="inline-flex items-center gap-2 tabular-nums"><Icon name="page" :size="14" />{{ pages }}</span>
        <template v-if="facts.writer">
            <BookWriter :writer="facts.writer" />
        </template>
        <span class="tabular-nums">{{ shortMoment(facts.changedAt, new Date()) }}</span>
    </div>
</template>
