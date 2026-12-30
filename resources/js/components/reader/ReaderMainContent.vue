<script setup lang="ts">
import CodeBlock from "@components/reader/CodeBlock.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import NoticePanel from "@components/feedback/NoticePanel.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { computed, useTemplateRef } from "vue";
import PageComponent from "@components/layout/PageComponent.vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import FoldedRichText from "@components/text/FoldedRichText.vue";
import LinkedText from "@components/text/LinkedText.vue";
import RichText from "@components/text/RichText.vue";
import TitledSection from "@components/display/TitledSection.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import type { ShownRecord } from "@components/reader/shownRecord";

/**
 * What the reader shows in its main column: its notices, the section that comes first, its body with
 * what a domain draws over it, the section a domain adds to it, and its other sections.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: ShownRecord;
    isPartLeftOut?: boolean;
}>();

// ----------[ State ]----------

const text = useTemplateRef<HTMLElement>("text");

// ----------[ Computed ]----------

const leading = computed(() => props.reader.leadingSection);

const bodyCase = computed(() => {
    if (props.reader.textBlocks.length > 0) return "blocks";
    if (props.reader.bodyHtml) return props.reader.hasFoldedBody ? "folded" : "html";

    return props.reader.body ? "text" : "none";
});

const bodyTitle = computed(() => (bodyCase.value === "none" ? undefined : props.reader.bodyTitle));

const isEmpty = computed(
    () =>
        bodyCase.value === "none" &&
        props.reader.leadingSection === undefined &&
        props.reader.notices.length === 0 &&
        props.reader.sections.length === 0,
);
</script>

<template>
    <div class="flex flex-col gap-6.5 pt-5 pb-7" data-reader-content>
        <div class="flex flex-col gap-6.5 px-6 empty:hidden">
            <template v-for="notice in reader.notices" :key="notice.title">
                <NoticePanel :is-danger="notice.isDanger" :title="notice.title" :text="notice.text">
                    <template v-if="notice.code" #body>
                        <CodeBlock :block="notice.code" is-wrapped />
                        <p class="text-text-3" data-notice-footnote>{{ notice.footnote }}</p>
                    </template>
                    <template v-if="notice.action">
                        <PageActionButton :action="notice.action" />
                    </template>
                </NoticePanel>
            </template>
            <template v-if="leading">
                <TitledSection :title="leading.title" :level="3" compact data-reader-leading-section>
                    <ReaderLines :lines="leading.lines" />
                </TitledSection>
            </template>
            <template v-if="bodyTitle">
                <h3 class="-mb-5.5 font-semibold">{{ bodyTitle }}</h3>
            </template>
            <template v-if="bodyCase !== 'none'">
                <div class="relative">
                    <div ref="text" data-reader-body>
                        <SwitchCase :value="bodyCase">
                            <template #blocks><TextBlocks :blocks="reader.textBlocks" /></template>
                            <template #folded><FoldedRichText :html="reader.bodyHtml!" /></template>
                            <template #html><RichText class="text-body" :html="reader.bodyHtml!" /></template>
                            <template #text>
                                <p class="whitespace-pre-wrap text-body text-text">
                                    <LinkedText :text="reader.body!" />
                                </p>
                            </template>
                        </SwitchCase>
                    </div>
                    <template v-if="reader.textPart">
                        <PageComponent :named="reader.textPart.textComponent" :part="reader.textPart" :text="text" />
                    </template>
                </div>
            </template>
            <template v-if="reader.sectionPart && !isPartLeftOut">
                <PageComponent :named="reader.sectionPart.component" :part="reader.sectionPart" :text="text" />
            </template>
            <template v-if="isEmpty && reader.emptyText">
                <EmptyState density="panel" :title="reader.emptyText" data-reader-empty />
            </template>
        </div>
        <template v-for="section in reader.sections" :key="section.title">
            <TitledSection :title="section.title" :level="3" :count="section.count" compact is-inset>
                <ReaderLines :lines="section.lines" is-inset />
            </TitledSection>
        </template>
    </div>
</template>
