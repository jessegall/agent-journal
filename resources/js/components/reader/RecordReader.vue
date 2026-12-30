<script setup lang="ts">
import { computed, ref } from "vue";
import Reader from "@components/reader/Reader.vue";
import RecordActions from "@components/reader/RecordActions.vue";
import RecordContent from "@components/reader/RecordContent.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import DetailsMenu from "@components/reader/DetailsMenu.vue";
import { useDetailsPlace } from "@components/reader/detailsPlace";
import { hasColumnIn, hasFactsIn } from "@components/reader/readerFacts";
import { provideReaderPart } from "@components/reader/readerPart";
import { shownRecordOf, type RecordParts } from "@components/reader/shownRecord";
import type { RecordReaderData } from "@/generated/types/core";
import { provideActionScope } from "@shared/usePageActions";

/**
 * One record as its page sends it: the header with its actions, the menu of the place of its details while no column has
 * it, and Close, then its whole title and its content in a main column and a column of facts, which run the reader's full
 * height unless the page adds below them; an action opens its form as a dialog. A page adds to the main column in `main`, below in the default slot and beside the actions in `actions`.
 */

// ----------[ Types ]----------

export type { RecordReaderData };

// ----------[ Setup ]----------

const props = defineProps<
    Partial<RecordParts> & {
        reader: RecordReaderData;
        fills?: boolean;
        hasPagePrimary?: boolean;
        isMainFirst?: boolean;
    }
>();

// ----------[ State ]----------

const isTitleSeen = ref(true);

// ----------[ Composables ]----------

const place = useDetailsPlace();

// ----------[ Computed ]----------

const record = computed(() => shownRecordOf(props.reader, props));

const hasContent = computed(
    () =>
        hasFactsIn(record.value) ||
        record.value.notices.length > 0 ||
        record.value.bodyHtml !== undefined ||
        record.value.body !== undefined ||
        record.value.leadingSection !== undefined ||
        record.value.sectionPart !== undefined ||
        record.value.sections.length > 0,
);

const titleOnPage = computed(() => {
    if (props.fills) return "none";

    return isTitleSeen.value ? "seen" : "passed";
});

// ----------[ Lifecycle ]----------

provideReaderPart();
provideActionScope(() => [...(props.recordActions?.forms ?? []), ...(props.reader.menu?.forms ?? [])]);
</script>

<template>
    <Reader :fills="fills">
        <template #header>
            <RecordHeader
                :title="record.title"
                :meta="record.meta"
                :icon="record.icon"
                :icon-status="record.iconStatus"
                :image="record.image"
                :context-menu="record.contextMenu"
                :menu="record.menu"
                :title-on-page="titleOnPage"
            >
                <slot name="headerActions">
                    <RecordActions :reader="record" :has-page-primary="hasPagePrimary">
                        <slot name="actions" />
                    </RecordActions>
                </slot>
                <template v-if="hasColumnIn(record)">
                    <DetailsMenu class="max-[760px]:hidden" :class="{ '@3xl:hidden': place === 'beside' }" />
                </template>
            </RecordHeader>
        </template>
        <template v-if="hasContent || $slots.main || !fills">
            <RecordContent
                :reader="record"
                :has-title="!fills"
                :is-main-first="isMainFirst"
                :class="[fills ? 'min-h-0' : 'min-h-fit', { 'flex-1': !$slots.default }]"
                @title-seen="isTitleSeen = $event"
            >
                <slot name="main" />
            </RecordContent>
        </template>
        <slot />
    </Reader>
</template>
