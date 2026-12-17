<script setup lang="ts">
import { computed } from "vue";
import Reader from "@components/reader/Reader.vue";
import RecordActions from "@components/reader/RecordActions.vue";
import RecordContent from "@components/reader/RecordContent.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import { hasFactsIn } from "@components/reader/readerFacts";
import type { RecordReaderData } from "@/generated/types/core";
import { provideActionScope } from "@/composables/usePageActions";

/**
 * One record as its page sends it: the header with its actions and Close, then its content in a main column and a
 * column of facts, which run the reader's full height unless the page adds below them; an action opens its form as a
 * dialog. A page adds to the main column in `main`, below in the default slot and beside the actions in `actions`.
 */

// ----------[ Types ]----------

export type { RecordReaderData };

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
    fills?: boolean;
    hasPagePrimary?: boolean;
}>();

// ----------[ Computed ]----------

const hasContent = computed(
    () =>
        hasFactsIn(props.reader) ||
        props.reader.notices.length > 0 ||
        props.reader.bodyHtml !== undefined ||
        props.reader.body !== undefined ||
        props.reader.sections.length > 0,
);

// ----------[ Lifecycle ]----------

provideActionScope({ forms: () => props.reader.menu?.forms ?? [] });
</script>

<template>
    <Reader :fills="fills">
        <template #header="{ isBar }">
            <RecordHeader
                :title="reader.title"
                :meta="reader.meta"
                :icon="reader.icon"
                :abstract="reader.subtitle"
                :facts="reader.facts"
                :is-bar="isBar"
            >
                <template #actions>
                    <template v-if="$slots.headerActions">
                        <slot name="headerActions" />
                    </template>
                    <template v-else>
                        <RecordActions :reader="reader" :has-page-primary="hasPagePrimary">
                            <slot name="actions" />
                        </RecordActions>
                    </template>
                </template>
            </RecordHeader>
        </template>
        <template v-if="hasContent || $slots.main">
            <RecordContent :reader="reader" :class="{ 'flex-1': !$slots.default }">
                <slot name="main" />
            </RecordContent>
        </template>
        <slot />
    </Reader>
</template>
