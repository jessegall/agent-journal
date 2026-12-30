<script setup lang="ts">
import { computed } from "vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { ReadingArticleData, ReaderAdditionData } from "@generated/types/core";
import type { BookPageStateData } from "@generated/types/books";
import { seenPage } from "../../seenPage";
import AskIconButton from "../ask/AskIconButton.vue";
import BookWriter from "../BookWriter.vue";
import DeletedTools from "./DeletedTools.vue";
import EditingTools from "./EditingTools.vue";
import NewParts from "./NewParts.vue";
import PhonePageMenu from "./PhonePageMenu.vue";
import ReadingTools from "./ReadingTools.vue";

/**
 * The bar above a page of a book: who is writing it or what is new on it, and what can be opened with it; while you
 * write in it, whether that is saved, and for a page that was deleted meanwhile, the way to put it back.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    pageState: BookPageStateData;
    recordComments: ReaderAdditionData;
    article: ReadingArticleData;
    phonePlace?: "start" | "end";
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const shows = computed(() => {
    if (props.pageState.deletion) return seenPage.value === props.pageState.href ? "deleted" : "nothing";

    return props.pageState.panel === "edit" ? "editing" : "reading";
});

const isWriting = computed(() => props.pageState.status === "writing");
</script>

<template>
    <SwitchCase :value="phonePlace ?? 'bar'">
        <template #start>
            <template v-if="pageState.writerChat && shows !== 'editing'">
                <AskIconButton :writer-chat="pageState.writerChat" />
            </template>
        </template>
        <template #end>
            <template v-if="shows === 'editing'"><EditingTools :href="pageState.href" /></template>
            <template v-else>
                <PhonePageMenu :page-state="pageState" :text-part="recordComments.textPart ?? null" />
            </template>
        </template>
        <template #bar>
            <div class="flex w-full items-center gap-1" data-page-tools>
                <SwitchCase :value="shows">
                    <template #deleted>
                        <template v-if="pageState.deletion">
                            <DeletedTools :deletion="pageState.deletion" :next-href="article.next?.href ?? null" />
                        </template>
                    </template>
                    <template #editing>
                        <span class="flex-1" />
                        <EditingTools :href="pageState.href" />
                    </template>
                    <template #reading>
                        <template v-if="isWriting">
                            <BookWriter :writer="{ ...pageState.writer, isWriting: true }" class="px-1 text-body" />
                        </template>
                        <template v-else-if="pageState.news?.sectionCount">
                            <NewParts :news="pageState.news" :next-new-href="pageState.nextNewHref" />
                        </template>
                        <span class="flex-1" />
                        <ReadingTools :page-state="pageState" :text-part="recordComments.textPart ?? null" />
                    </template>
                </SwitchCase>
            </div>
        </template>
    </SwitchCase>
</template>
