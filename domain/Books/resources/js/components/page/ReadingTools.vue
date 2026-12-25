<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { translate } from "@shared/translate";
import type { ReaderTextPartData } from "@generated/types/core";
import type { BookPageStateData } from "@generated/types/books";
import AskButton from "../ask/AskButton.vue";

/**
 * What can be opened with a page of a book that is read: its comments with how many there are, its history, and the page
 * to write in. What is open closes with the same button.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    pageState: BookPageStateData;
    textPart: ReaderTextPartData | null;
}>();

// ----------[ Computed ]----------

const isCommentsOpen = computed(() => props.pageState.panel === "comments");
const isHistoryOpen = computed(() => props.pageState.panel === "history");
</script>

<template>
    <template v-if="textPart">
        <BaseButton
            :href="isCommentsOpen ? pageState.href : (pageState.commentsHref ?? undefined)"
            preserve-state
            preserve-scroll
            :aria-pressed="isCommentsOpen"
            :aria-label="textPart.title"
            :title="textPart.title"
            class="flex h-7 items-center gap-1.5 rounded-full px-2 text-body tabular-nums focus-visible:outline-2 focus-visible:outline-focus"
            :class="isCommentsOpen ? 'bg-sel text-text' : 'text-text-3 hover:bg-hover hover:text-text'"
            data-page-comments
        >
            <Icon name="speech" :size="15" />
            <template v-if="textPart.count > 0">{{ textPart.count }}</template>
        </BaseButton>
    </template>
    <IconButton
        icon="clock"
        round
        size="lg"
        :label="translate('core.frontend.editor.history')"
        :pressed="isHistoryOpen"
        :href="isHistoryOpen ? pageState.href : pageState.historyHref"
        preserve-state
        preserve-scroll
        data-page-history
    />
    <template v-if="!isHistoryOpen && pageState.status !== 'writing'">
        <IconButton
            icon="pencil"
            round
            size="lg"
            :label="translate('books.frontend.page.edit')"
            :href="pageState.editHref"
            preserve-state
            preserve-scroll
            data-page-edit
        />
    </template>
    <ItemMenuButton :mark="pageState.menu.mark" :subject="pageState.bookTitle" data-book-menu />
    <template v-if="pageState.writerChat"><AskButton :writer-chat="pageState.writerChat" class="ml-2" /></template>
</template>
