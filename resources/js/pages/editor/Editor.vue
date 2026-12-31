<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import CompareView from "@components/editor/CompareView.vue";
import TextEditor from "@components/editor/TextEditor.vue";
import { useTextSaving } from "@components/editor/useTextSaving";
import FloatingNotice from "@components/feedback/FloatingNotice.vue";
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import ShippedComparison from "@components/shipped/ShippedComparison.vue";
import { useShippedView } from "@components/shipped/useShippedView";
import TextWordsOffers from "@components/text/TextWordsOffers.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import EditorPageLayout from "@layouts/EditorPageLayout.vue";
import { pageComponent } from "@layouts/pageComponents";
import { provideEditorWords } from "@shared/editorWords";
import { dayTime } from "@shared/format";
import { addressedWordsKey, type QuotedWords } from "@shared/quotedWords";
import { translate } from "@shared/translate";
import { useViewer } from "@/composables/useViewer";
import type {
    ChildScreenTabData,
    EditorAddressData,
    EditorFieldsData,
    EditorTextData,
    PagePanelData,
    ReaderTitleExtensionData,
    ShippedPartData,
    ShippedStateData,
    TextWordsOfferData,
} from "@generated/types/core";

/**
 * The page a document, a skill or an instruction is read and written on.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: EditorTextData;
    textFields: EditorFieldsData;
    textAddress: EditorAddressData;
    titleExtensions: ReaderTitleExtensionData[];
    panels: ChildScreenTabData[];
    quotePanel: ChildScreenTabData | null;
    wordsOffers: TextWordsOfferData[];
    panel: PagePanelData;
    shipped: ShippedStateData | null;
    originals?: ShippedPartData[];
}>();

defineOptions({
    inheritAttrs: false,
});

const WORDS = provideEditorWords((shown) => editor.value?.showWords(shown));

// ----------[ State ]----------

const editor = useTemplateRef<InstanceType<typeof TextEditor>>("editor");
const isComparing = ref(false);
const filesLine = ref<string | null>(null);

// ----------[ Composables ]----------

const viewer = useViewer();
const comparison = useShippedView(() => props.shipped);

const { title, body, state, refusal, save, keepTyped, loadSaved } = useTextSaving(
    () => props.text,
    () => props.textAddress,
);

// ----------[ Computed ]----------

const shownTitle = computed(() => title.value || props.text.shownTitle);
const isUnsaved = computed(() => state.value === "failed" || state.value === "changed");
const authorLine = computed(() => (isUnsaved.value ? translate("core.frontend.editor.not_saved") : lineWithTime()));
const typedText = computed(() => ({ name: viewer.name.value, body: body.value }));
const other = computed(() => ({ name: props.text.authorName, body: props.text.body }));

const notice = computed(() => {
    if (state.value === "failed") {
        const text = refusal.value ?? translate("core.frontend.editor.not_saved_notice");

        return { text, action: translate("core.frontend.words.try_again"), run: save };
    }

    if (state.value === "changed") {
        const text = translate("core.frontend.editor.changed_notice", { name: props.text.authorName });

        return { text, action: translate("core.frontend.editor.compare"), run: compare };
    }

    return filesLine.value ? { text: filesLine.value } : null;
});

// ----------[ Lifecycle ]----------

onMounted(() => {
    window.addEventListener("keydown", pressKey);
    openAddressedWords();
});

onBeforeUnmount(() => window.removeEventListener("keydown", pressKey));

// ----------[ Methods ]----------

function lineWithTime(): string {
    const { authorLine: line, authorTime } = props.text;

    return authorTime ? `${line}, ${dayTime(authorTime, new Date())}` : line;
}

function quote(chosen: QuotedWords): void {
    if (!props.quotePanel) return;

    WORDS.quote.value = chosen;

    if (props.panel.openKey !== props.quotePanel.key) open(props.quotePanel.href);
}

function openAddressedWords(): void {
    if (!props.quotePanel || props.panel.openKey === props.quotePanel.key || addressedWordsKey() === null) return;

    open(`${props.quotePanel.href}${window.location.hash}`);
}

function open(href: string): void {
    router.visit(href, { preserveState: true, preserveScroll: true });
}

function pressKey(event: KeyboardEvent): void {
    const isPanelKey = event.code === "Backslash" && event.shiftKey && (event.metaKey || event.ctrlKey);

    if (!isPanelKey || !props.panels[0]) return;

    event.preventDefault();
    open(props.panel.openKey && props.panel.closeHref ? props.panel.closeHref : props.panels[0].href);
}

function compare(): void {
    isComparing.value = true;
}

function saveTypedText(): void {
    isComparing.value = false;
    keepTyped();
}

function loadSavedText(): void {
    isComparing.value = false;
    loadSaved();
}
</script>

<template>
    <template v-if="comparison.isOpen.value && shipped">
        <ShippedComparison :name="shownTitle" :state="shipped" :parts="originals" @close="comparison.close" />
    </template>
    <template v-else>
        <EditorPageLayout
            :title="shownTitle"
            :text="text"
            :text-fields="textFields"
            :panels="panels"
            :panel="panel"
            :shipped="shipped"
            @compare="comparison.open"
        >
            <template v-if="isComparing">
                <CompareView
                    :yours="typedText"
                    :other="other"
                    @keep-yours="saveTypedText"
                    @keep-other="loadSavedText"
                />
            </template>
            <template v-else>
                <TextEditor
                    ref="editor"
                    v-model:title="title"
                    v-model:body="body"
                    class="px-6 pt-22 pb-15 max-[760px]:px-5 max-[760px]:pt-7"
                    :title-placeholder="textFields.titlePlaceholder"
                    :title-limit="textFields.titleLimit"
                    :body-placeholder="textFields.bodyPlaceholder"
                    :is-readonly="!textAddress.saveHref"
                    :is-title-fixed="textFields.isTitleFixed"
                    :quote-label="quotePanel?.label"
                    :placeholders="textFields.placeholders"
                    :record-names="text.recordNames"
                    :files-href="textFields.filesHref"
                    :previous-body="text.previousBody ?? undefined"
                    :marked-words="WORDS.marked.value"
                    :pointed-words="WORDS.pointed.value"
                    @quote="quote"
                    @files="filesLine = $event"
                >
                    <template #author>
                        <ActorAvatar :name="text.authorName" />
                        <span role="status">{{ authorLine }}</span>
                        <template v-for="part in titleExtensions" :key="part.component.path">
                            <PageComponent :named="part.component" :part="part" />
                        </template>
                    </template>
                    <template #offers="{ words, hide }">
                        <TextWordsOffers :offers="wordsOffers" :words="words" is-icon @taken="hide" />
                    </template>
                </TextEditor>
            </template>
            <template v-if="notice && !isComparing" #notice>
                <FloatingNotice :text="notice.text">
                    <template v-if="notice.action">
                        <SecondaryButton size="small" @click="notice.run">
                            {{ notice.action }}
                        </SecondaryButton>
                    </template>
                </FloatingNotice>
            </template>
            <template v-if="panel.component" #panel>
                <component
                    :is="pageComponent(panel.component)"
                    v-bind="$attrs"
                    :text="text"
                    :text-address="textAddress"
                />
            </template>
        </EditorPageLayout>
    </template>
</template>
