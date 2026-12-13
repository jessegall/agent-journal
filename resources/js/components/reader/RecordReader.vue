<script setup lang="ts">
import { computed, ref } from "vue";
import CreationDialog from "@components/dialog/CreationDialog.vue";
import PageActionHost from "@components/dialog/PageActionHost.vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import Reader from "@components/reader/Reader.vue";
import { hasFactsIn } from "@components/reader/readerFacts";
import RecordContent from "@components/reader/RecordContent.vue";
import type { MenuData, PageActionData, PageMenuActionData, RecordReaderData } from "@/generated/types/core";
import { pageActionsOf } from "@shared/menuActions";

/**
 * One record beside its list, as its page sends it: a line above the title, the title with its menu's actions, a
 * line under it, its state and fields, a body of text and titled sections of lines. An action opens its form as a
 * dialog. What the page adds below them goes in its slot, which has no padding, and beside the actions in `actions`.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
    fills?: boolean;
    back?: { href: string; label: string };
}>();

// ----------[ State ]----------

const openForm = ref<string | null>(null);

// ----------[ Computed ]----------

const menuActions = computed(() => pageActionsOf(props.reader.menu));
const leadingAction = computed(() => leadingActionOf(props.reader.menu));

const actions = computed(() => ({
    primary: leadingAction.value,
    secondary: menuActions.value.filter((action) => action !== leadingAction.value),
}));

const hasActions = computed(() => menuActions.value.length > 0);

const hasContent = computed(
    () =>
        hasFactsIn(props.reader) ||
        props.reader.bodyHtml !== undefined ||
        props.reader.body !== undefined ||
        props.reader.sections.length > 0,
);

const shownForm = computed(() => props.reader.menu?.forms.find((form) => form.dialog === openForm.value));

// ----------[ Methods ]----------

function leadingActionOf(menu: MenuData | null): PageActionData | undefined {
    const first = menu?.groups.find((group) => group.key === "primary")?.items[0]?.action;

    return first?.type === "page" ? (first as PageMenuActionData).page : undefined;
}

function openDialog(action: PageActionData): void {
    openForm.value = action.dialog;
}
</script>

<template>
    <PageActionHost @dialog="openDialog">
        <div class="h-full" :class="fills ? 'overflow-hidden' : 'overflow-y-auto'">
            <Reader :title="reader.title" :abstract="reader.subtitle" :fills="fills" :back="back">
                <template v-if="reader.meta && !fills" #meta>
                    <span class="font-mono tabular-nums" data-reader-meta>{{ reader.meta }}</span>
                </template>
                <template v-if="hasActions || $slots.actions" #actions>
                    <template v-if="hasActions">
                        <HeaderActions :actions="actions" />
                    </template>
                    <slot name="actions" />
                </template>
                <template v-if="hasContent">
                    <RecordContent :reader="reader" />
                </template>
                <slot />
            </Reader>
            <template v-if="shownForm">
                <CreationDialog :form="shownForm" @close="openForm = null" />
            </template>
        </div>
    </PageActionHost>
</template>
