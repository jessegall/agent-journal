<script setup lang="ts">
import DataTable from "@components/display/DataTable.vue";
import Icon from "@components/icon/Icon.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import { shortMoment } from "@shared/format";
import { translate } from "@shared/translate";
import type { BookFactsData, BooksIndexPage } from "@generated/types/books";
import BookWriter from "../../components/BookWriter.vue";

/**
 * The books in a table: what each is about, how many of its pages are written, its project and who works on it.
 */

// ----------[ Setup ]----------

defineProps<BooksIndexPage>();

const COLUMNS = [
    { key: "book", label: translate("books.frontend.index.column.book"), fills: true },
    { key: "pages", label: translate("books.frontend.index.column.pages") },
    { key: "project", label: translate("books.frontend.index.column.project") },
    { key: "writer", label: translate("books.frontend.index.column.writer") },
    { key: "changed", label: translate("books.frontend.index.column.changed"), isNumeric: true },
];

// ----------[ Methods ]----------

function pagesOf(book: BookFactsData): string {
    if (book.writtenCount === book.pageCount) return String(book.pageCount);

    return translate("books.frontend.index.written", { written: book.writtenCount, count: book.pageCount });
}
</script>

<template>
    <div class="@container/page flex h-full min-h-0 flex-col" data-books-page>
        <PageHeader :title="title" :count="books.length" />
        <div class="min-h-0 flex-1 overflow-y-auto" scroll-region>
            <DataTable
                :columns="COLUMNS"
                :items="books"
                :item-key="(book) => book.id"
                :item-href="(book) => book.href"
            >
                <template #cell="{ column, item }">
                    <template v-if="column.key === 'book'">
                        <span class="flex min-w-0 items-center gap-4 py-3">
                            <span class="grid size-8 flex-none place-items-center rounded-control bg-sel text-text-2">
                                <Icon name="books" :size="16" />
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-text">{{ item.title }}</span>
                                <span class="block truncate text-text-3">{{ item.summary }}</span>
                            </span>
                        </span>
                    </template>
                    <template v-else-if="column.key === 'pages'">{{ pagesOf(item) }}</template>
                    <template v-else-if="column.key === 'project'">{{ item.project }}</template>
                    <template v-else-if="column.key === 'writer'">
                        <template v-if="item.writer?.isWriting"><BookWriter :writer="item.writer" /></template>
                    </template>
                    <template v-else>{{ shortMoment(item.changedAt, new Date()) }}</template>
                </template>
            </DataTable>
        </div>
    </div>
</template>
