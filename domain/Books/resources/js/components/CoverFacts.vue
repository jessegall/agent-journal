<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import { timeOrDate } from "@shared/format";
import type { BookFactsData } from "@generated/types/books";
import { pagesInWords } from "../bookFacts";
import BookWriter from "./BookWriter.vue";

/**
 * The line of facts on the cover of a book: its project, how far it is, who writes it and when it changed last.
 */

// ----------[ Setup ]----------

defineProps<{
    facts: BookFactsData;
}>();
</script>

<template>
    <div
        class="flex flex-wrap items-center gap-x-5.5 gap-y-2 max-[760px]:gap-x-4 text-body text-text-2"
        data-cover-facts
    >
        <template v-if="facts.project">
            <span class="inline-flex items-center gap-2">
                <Icon name="folder" :size="14" />
                {{ facts.project }}
            </span>
        </template>
        <span class="inline-flex items-center gap-2 tabular-nums">
            <Icon name="page" :size="14" />
            {{ pagesInWords(facts) }}
        </span>
        <BookWriter :writer="facts.writer" />
        <span class="tabular-nums max-[760px]:hidden">{{ timeOrDate(facts.changedAt, new Date()) }}</span>
    </div>
</template>
