<script setup lang="ts">
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { WriterChatData, BookFactsData } from "@generated/types/books";
import AskIconButton from "./ask/AskIconButton.vue";
import AskButton from "./ask/AskButton.vue";

/**
 * The bar above the cover of a book.
 */

// ----------[ Setup ]----------

defineProps<{
    writerChat: WriterChatData | null;
    facts: BookFactsData;
    phonePlace?: "start" | "end";
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <SwitchCase :value="phonePlace ?? 'bar'">
        <template #start>
            <template v-if="writerChat"><AskIconButton :writer-chat="writerChat" /></template>
        </template>
        <template #end>
            <ItemMenuButton :mark="facts.menu.mark" :subject="facts.title" />
        </template>
        <template #bar>
            <div class="flex w-full items-center justify-end gap-1.5" data-cover-tools>
                <ItemMenuButton :mark="facts.menu.mark" :subject="facts.title" data-book-menu />
                <template v-if="writerChat"><AskButton :writer-chat="writerChat" /></template>
            </div>
        </template>
    </SwitchCase>
</template>
