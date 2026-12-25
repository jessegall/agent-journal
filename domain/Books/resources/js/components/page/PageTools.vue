<script setup lang="ts">
import { computed } from "vue";
import type { RecordReaderData } from "@generated/types/core";
import type { BookPageStateData } from "@generated/types/books";
import BookWriter from "../BookWriter.vue";
import EditingTools from "./EditingTools.vue";
import NewParts from "./NewParts.vue";
import ReadingTools from "./ReadingTools.vue";

/**
 * The bar above a page of a book: who is writing it, and what can be opened with it; while you write in it, whether that
 * is saved.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    pageState: BookPageStateData;
    record: RecordReaderData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const isEditing = computed(() => props.pageState.panel === "edit");
const isWriting = computed(() => props.pageState.status === "writing" && !isEditing.value);
</script>

<template>
    <div class="flex w-full items-center gap-1" data-page-tools>
        <template v-if="isWriting">
            <BookWriter :writer="{ ...pageState.writer, isWriting: true }" class="text-body" />
        </template>
        <template v-else-if="pageState.news?.partCount">
            <NewParts :news="pageState.news" :next-new-href="pageState.nextNewHref" />
        </template>
        <span class="flex-1" />
        <template v-if="isEditing"><EditingTools :href="pageState.href" /></template>
        <template v-else><ReadingTools :page-state="pageState" :text-part="record.textPart ?? null" /></template>
    </div>
</template>
