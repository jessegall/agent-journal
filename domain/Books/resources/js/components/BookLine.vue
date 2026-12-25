<script setup lang="ts">
import { computed } from "vue";
import { timeOrDate } from "@shared/format";
import { translate } from "@shared/translate";
import type { BookListItemData } from "@generated/types/books";
import { pagesInNumbers, pagesInWords } from "../bookFacts";
import BookColumns from "./BookColumns.vue";
import BookWriter from "./BookWriter.vue";

/**
 * One book in the list: what it is about, how far it is, its project, who writes in it now and when it changed last.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: BookListItemData;
}>();

// ----------[ Computed ]----------

const facts = computed(() => props.item.facts);
const phoneLine = computed(() => [pagesInWords(facts.value), facts.value.project].filter(Boolean).join(" · "));
</script>

<template>
    <BookColumns :href="facts.href" icon="books" :title="facts.title" :line="facts.summary" :phone-line="phoneLine">
        <template #pages>{{ pagesInNumbers(facts) }}</template>
        <template #project>{{ facts.project }}</template>
        <template #writer>
            <template v-if="facts.writer.isWriting"><BookWriter :writer="facts.writer" /></template>
        </template>
        <template #end>
            <template v-if="facts.writer.isWriting">
                <span class="text-status-working @min-[860px]:hidden">
                    {{ translate("books.frontend.status.writing") }}
                </span>
            </template>
            <span :class="{ '@max-[860px]:hidden': facts.writer.isWriting }">
                {{ timeOrDate(facts.changedAt, new Date()) }}
            </span>
        </template>
    </BookColumns>
</template>
