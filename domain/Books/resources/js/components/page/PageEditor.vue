<script setup lang="ts">
import { onBeforeUnmount, watch } from "vue";
import CompareView from "@components/editor/CompareView.vue";
import TextEditor from "@components/editor/TextEditor.vue";
import { useTextSaving } from "@components/editor/useTextSaving";
import PageOutline from "@components/reading/PageOutline.vue";
import type { EditorAddressData, EditorFieldsData, EditorTextData, ReadingArticleData } from "@generated/types/core";
import { useReadingPage } from "@/composables/readingPage";
import { useViewer } from "@/composables/useViewer";
import { pageSaving } from "../../pageSaving";

/**
 * A page of a book you write in, where it is read: its title and its words, saved while you type. When somebody else
 * changed it meanwhile, both texts stand beside each other until you choose one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: EditorTextData;
    textFields: EditorFieldsData;
    textAddress: EditorAddressData;
    article: ReadingArticleData;
}>();

// ----------[ Composables ]----------

const viewer = useViewer();
const reading = useReadingPage();

const { title, body, state, save, keepTyped, loadSaved } = useTextSaving(
    () => props.text,
    () => props.textAddress,
);

// ----------[ Watchers ]----------

watch(state, (shown) => (pageSaving.value = { state: shown, save }), { immediate: true });
watch(title, nameOnPage, { immediate: true });

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => {
    pageSaving.value = null;
    nameOnPage(null);
});

// ----------[ Methods ]----------

function nameOnPage(shown: string | null): void {
    if (reading) reading.writtenTitle.value = shown;
}
</script>

<template>
    <template v-if="state === 'changed'">
        <CompareView
            :yours="{ name: viewer.name.value, body }"
            :other="{ name: text.authorName, body: text.body }"
            @keep-yours="keepTyped"
            @keep-other="loadSaved"
        />
    </template>
    <template v-else>
        <div class="reading-columns" data-page-editor>
            <TextEditor
                v-model:title="title"
                v-model:body="body"
                class="mx-0!"
                is-reading
                :title-placeholder="textFields.titlePlaceholder"
                :title-limit="textFields.titleLimit"
                :body-placeholder="textFields.bodyPlaceholder"
                :record-names="text.recordNames"
                :files-href="textFields.filesHref"
            >
                <template v-if="article.chapter" #above>
                    <p class="m-0 mb-2.5 text-body leading-5 font-medium text-text-2 max-[760px]:hidden">
                        {{ article.chapter }}
                    </p>
                </template>
            </TextEditor>
            <aside class="reading-aside">
                <template v-if="article.outline.length > 1">
                    <PageOutline :entries="article.outline" class="reading-outline sticky top-0" />
                </template>
            </aside>
        </div>
    </template>
</template>
