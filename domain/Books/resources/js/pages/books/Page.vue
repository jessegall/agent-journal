<script setup lang="ts">
import { useHttp } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, provide, watch } from "vue";
import TextChanges from "@components/editor/TextChanges.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import ReadingArticle from "@components/reading/ReadingArticle.vue";
import type {
    EditorAddressData,
    EditorFieldsData,
    EditorTextData,
    EditorVersionData,
    ReaderAdditionData,
    ReadingArticleData,
} from "@generated/types/core";
import type { BookPageStateData } from "@generated/types/books";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";
import { useRoomForChat } from "../../composables/useRoomForChat";
import { seenPage } from "../../seenPage";
import DeletedTools from "../../components/page/DeletedTools.vue";
import GonePage from "../../components/page/GonePage.vue";
import { panelCloseHrefKey } from "../../components/page/panelCloseHref";
import PageCommentsPanel from "../../components/page/PageCommentsPanel.vue";
import PageEditor from "../../components/page/PageEditor.vue";
import PageHistoryPanel from "../../components/page/PageHistoryPanel.vue";
import PlannedPageActions from "../../components/page/PlannedPageActions.vue";

/**
 * A page of a book that is read, with the comments on its words and what is open beside it, or that is written in.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    article: ReadingArticleData;
    pageState: BookPageStateData;
    recordComments: ReaderAdditionData;
    text?: EditorTextData;
    textFields?: EditorFieldsData;
    textAddress?: EditorAddressData;
    versions?: EditorVersionData[];
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

provide(
    panelCloseHrefKey,
    computed(() => props.pageState.href),
);

const reading = useHttp({});

// ----------[ Computed ]----------

const isPlanned = computed(() => props.pageState.status === "planned");
const isOldVersion = computed(() => props.pageState.panel === "history" && props.text !== undefined);
const textPart = computed(() => (isOldVersion.value ? undefined : props.recordComments.textPart));
const newBlocks = computed(() => (isOldVersion.value ? [] : (props.pageState.news?.blocks ?? [])));

// ----------[ Watchers ]----------

watch(() => props.pageState.readHref, keepAsRead);

// ----------[ Lifecycle ]----------

useRoomForChat();

useShortcuts(translate("core.frontend.shared.shortcuts.this_page"), [
    { keys: ["/"], does: translate("books.frontend.page.key_add_block") },
    { keys: ["Alt", "↑"], does: translate("books.frontend.page.key_move_up") },
    { keys: ["Alt", "↓"], does: translate("books.frontend.page.key_move_down") },
]);

onMounted(keepAsRead);
onUnmounted(forgetAsSeen);

// ----------[ Methods ]----------

function forgetAsSeen(): void {
    seenPage.value = null;
}

function keepAsRead(): void {
    if (props.pageState.deletion !== null) return;

    seenPage.value = props.pageState.href;
    void reading.post(props.pageState.readHref);
}
</script>

<template>
    <template v-if="pageState.deletion && seenPage !== pageState.href">
        <GonePage :deletion="pageState.deletion" :book-href="pageState.bookHref" />
    </template>
    <template v-else-if="pageState.panel === 'edit' && text && textFields && textAddress">
        <PageEditor :text="text" :text-fields="textFields" :text-address="textAddress" :article="article" />
    </template>
    <template v-else>
        <ReadingArticle
            :article="article"
            :progress="pageState.status"
            :new-blocks="newBlocks"
            :hides-outline="pageState.panel === 'history'"
        >
            <template v-if="isPlanned" #actions>
                <PlannedPageActions :edit-href="pageState.editHref" :writer-chat="pageState.writerChat" />
            </template>
            <template v-if="isOldVersion && text" #text>
                <TextChanges :before="text.previousBody ?? text.body" :after="text.body" is-reading />
            </template>
            <template v-if="textPart" #over-text="{ element }">
                <PageComponent :named="textPart.textComponent" :part="textPart" :text="element" />
            </template>
            <template v-if="pageState.panel" #aside>
                <template v-if="pageState.panel === 'comments' && recordComments.textPart">
                    <PageCommentsPanel :part="recordComments.textPart" />
                </template>
                <template v-else-if="versions">
                    <PageHistoryPanel :versions="versions" :restore="text?.primaryAction ?? null" />
                </template>
            </template>
        </ReadingArticle>
        <template v-if="pageState.deletion">
            <div
                class="fixed inset-x-2 bottom-2 z-20 hidden items-center rounded-card border border-border-2 bg-raised p-2 shadow-(--shadow-window) max-[760px]:flex"
            >
                <DeletedTools :deletion="pageState.deletion" :next-href="article.next?.href ?? null" />
            </div>
        </template>
    </template>
</template>
