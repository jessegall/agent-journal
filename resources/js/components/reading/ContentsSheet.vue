<script setup lang="ts">
import CloseButton from "@components/button/CloseButton.vue";
import Sheet from "@components/dialog/Sheet.vue";
import BackButton from "@components/reading/BackButton.vue";
import ContentsLink from "@components/reading/ContentsLink.vue";
import ContentsList from "@components/reading/ContentsList.vue";
import type { PageBefore } from "@shared/pageBefore";
import { translate } from "@shared/translate";
import type { OutlineEntryData, ReadingContentsData } from "@/generated/types/core";

/**
 * On a phone, the headings of the page and the contents of the whole, in a sheet from the bottom with the way back under
 * them.
 */

// ----------[ Setup ]----------

defineProps<{
    isOpen: boolean;
    name: string;
    contents: ReadingContentsData;
    outline: OutlineEntryData[];
    currentPath: string;
    backPage: PageBefore;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ Methods ]----------

function goTo(anchor: string): void {
    emit("close");
    document.getElementById(anchor)?.scrollIntoView({ block: "start" });
}
</script>

<template>
    <Sheet :is-open="isOpen" :label="name" @close="emit('close')">
        <div class="flex max-h-[80dvh] flex-col" data-contents-sheet>
            <header class="flex h-13 flex-none items-center justify-between border-b border-line pr-3 pl-2.5">
                <h2 class="m-0 min-w-0 truncate text-[15px] font-semibold text-text">{{ name }}</h2>
                <CloseButton :label="translate('core.frontend.words.close')" @click="emit('close')" />
            </header>
            <div class="min-h-0 flex-1 overflow-y-auto px-2.5 py-2">
                <template v-if="outline.length > 1">
                    <p class="m-0 px-2 pt-1.5 pb-1 text-body text-text-3">
                        {{ translate("core.frontend.reading.on_this_page") }}
                    </p>
                    <ul class="m-0 mb-2.5 flex list-none flex-col border-b border-line pb-1.5">
                        <template v-for="entry in outline" :key="entry.anchor">
                            <li><ContentsLink :label="entry.text" @click="goTo(entry.anchor)" /></li>
                        </template>
                    </ul>
                </template>
                <ContentsList :contents="contents" :current-path="currentPath" :label="name" />
            </div>
            <footer class="flex h-13 flex-none items-center border-t border-line px-2.5">
                <BackButton :page="backPage" />
            </footer>
        </div>
    </Sheet>
</template>
