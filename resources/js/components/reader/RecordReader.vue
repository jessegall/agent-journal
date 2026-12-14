<script setup lang="ts">
import { computed } from "vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import Reader from "@components/reader/Reader.vue";
import { hasFactsIn } from "@components/reader/readerFacts";
import RecordContent from "@components/reader/RecordContent.vue";
import type { MenuData, PageActionData, PageMenuActionData, RecordReaderData } from "@/generated/types/core";
import { pageActionsOf } from "@shared/menuActions";
import { provideActionScope } from "@/composables/usePageActions";

/**
 * One record beside its list, as its page sends it: a line above the title, the title with the first few actions of its
 * menu, which holds them all, a line under it, its state and fields, a body of text and titled sections of lines. An action opens its form as a
 * dialog. What the page adds below them goes in its slot, which has no padding, and beside the actions in `actions`.
 */

// ----------[ Types ]----------

export type { RecordReaderData };

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
    fills?: boolean;
    back?: { href: string; label: string };
}>();

const SHOWN_ACTION_COUNT = 3;

// ----------[ Computed ]----------

const leadingAction = computed(() => leadingActionOf(props.reader.menu));
const shownActions = computed(() => shownActionsOf(props.reader));

const actions = computed(() => ({
    primary: leadingAction.value,
    secondary: shownActions.value.filter((action) => action !== leadingAction.value),
}));

const hasActions = computed(() => shownActions.value.length > 0);

const hasContent = computed(
    () =>
        hasFactsIn(props.reader) ||
        props.reader.bodyHtml !== undefined ||
        props.reader.body !== undefined ||
        props.reader.sections.length > 0,
);

// ----------[ Lifecycle ]----------

provideActionScope({ forms: () => props.reader.menu?.forms ?? [] });

// ----------[ Methods ]----------

function shownActionsOf(reader: RecordReaderData): PageActionData[] {
    const all = pageActionsOf(reader.menu);

    if (!reader.contextMenu) return all;

    return all.filter((action) => !action.isDangerous).slice(0, SHOWN_ACTION_COUNT);
}

function leadingActionOf(menu: MenuData | null): PageActionData | undefined {
    const first = menu?.groups.find((group) => group.key === "primary")?.items[0]?.action;

    return first?.type === "page" ? (first as PageMenuActionData).page : undefined;
}
</script>

<template>
    <div class="h-full" :class="fills ? 'overflow-hidden' : 'overflow-y-auto'">
        <Reader :title="reader.title" :abstract="reader.subtitle" :fills="fills" :back="back">
            <template v-if="reader.meta && !fills" #meta>
                <span class="font-mono tabular-nums" data-reader-meta>{{ reader.meta }}</span>
            </template>
            <template v-if="hasActions || reader.contextMenu || $slots.actions" #actions>
                <template v-if="hasActions">
                    <HeaderActions :actions="actions" />
                </template>
                <slot name="actions" />
                <template v-if="reader.contextMenu">
                    <ItemMenuButton :mark="reader.contextMenu" :subject="reader.title" :menu="reader.menu" />
                </template>
            </template>
            <template v-if="hasContent">
                <RecordContent :reader="reader" />
            </template>
            <slot />
        </Reader>
    </div>
</template>
