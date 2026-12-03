<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import { computed, ref, useSlots, watch } from "vue";
import Button from "@/components/library/Button.vue";
import EmptyState from "@/components/library/EmptyState.vue";
import HeaderActions from "@/components/library/HeaderActions.vue";
import ListPager from "@/components/library/ListPager.vue";
import ListPageRow from "@/components/library/ListPageRow.vue";
import ListReaderLayout from "@/components/library/ListReaderLayout.vue";
import ListSearch from "@/components/library/ListSearch.vue";
import PageFilters from "@/components/library/PageFilters.vue";
import PageHeader from "@/components/library/PageHeader.vue";
import PageViews from "@/components/library/PageViews.vue";
import ReaderStart from "@/components/library/ReaderStart.vue";
import { useListQuery } from "@/composables/useListQuery";
import CreationDialog from "@/components/library/CreationDialog.vue";
import type { CreationDialogHandle } from "@/components/creation/guidedCreation";
import type { ListPageLayoutData, PageActionData } from "@/generated/types/core";
import { pageComponent } from "./pageComponents";

/**
 * A list page, drawn from the layout its page object sends: header, search, actions, views, filters, rows (default or
 * the page's own row component), empty state, pager, and the reader beside the list. A page fills only its reader,
 * and opens the dialog an action names.
 */
// The page's own attributes, such as its data marker, go on the list, not on the creation dialogs beside it.
defineOptions({ inheritAttrs: false });

const props = defineProps<{ layout: ListPageLayoutData; isReaderShown?: boolean }>();
const emit = defineEmits<{ dialog: [action: PageActionData] }>();

defineSlots<{ reader?: () => unknown }>();

const slots = useSlots();
const { visit } = useListQuery();

watch(() => props.layout.title, (title) => setLayoutProps({ title }), { immediate: true });

// The parts of the layout the template draws, each by its own name.
const listSearch = computed(() => props.layout.search);
const pager = computed(() => props.layout.pager);
const start = computed(() => props.layout.start);
const primary = computed(() => props.layout.actions.primary);

const rowComponent = computed(() => {
    const named = props.layout.rowComponent;

    return named === undefined ? ListPageRow : pageComponent(named);
});
const isSearched = computed(() => (listSearch.value?.words ?? "").trim() !== "");
const hasReader = computed(() => start.value !== undefined || slots.reader !== undefined);
/** The empty state's one call to action: the primary action alone, as a single button without its options. */
const primaryOnly = computed(() => ({ primary: withoutOptions(primary.value), secondary: [], menu: [], menuLabel: "" }));

function withoutOptions(action: PageActionData | null | undefined): PageActionData | undefined {
    return action ? { ...action, options: [], optionsLabel: null } : undefined;
}

const forms = ref<Record<string, CreationDialogHandle | null>>({});

/**
 * Opens the creation form an action names, filled in by hand or drafted by an agent; an action naming a dialog the
 * layout does not hold is handed to the page.
 */
function openDialog(action: PageActionData): void {
    const form = action.dialog === null ? undefined : forms.value[action.dialog];

    if (form === undefined || form === null) emit("dialog", action);
    else if (action.isDrafted) form.startGuided();
    else form.open();
}

/** Reads the list again with the words searched for, clearing the page and what a new search clears. */
function search(words: string | null): void {
    const query = listSearch.value;

    if (query === undefined) return;

    const cleared = Object.fromEntries(query.clears.map((parameter) => [parameter, null]));
    visit({ ...cleared, [query.parameter]: words });
}
</script>

<template>
    <template v-if="layout.isBlank">
        <div class="relative h-full" v-bind="$attrs" data-list-page data-list-page-blank>
            <EmptyState v-bind="layout.empty" fill data-list-page-empty>
                <template v-if="primary">
                    <HeaderActions :actions="primaryOnly" is-call-to-action @dialog="openDialog" />
                </template>
            </EmptyState>
        </div>
    </template>
    <template v-else>
    <ListReaderLayout :narrow-shows="isReaderShown ? 'reader' : 'list'" :back="{ href: layout.listHref, label: layout.title }"
        v-bind="$attrs" data-list-page>
        <template #top>
            <PageHeader :title="layout.title" :count="layout.total">
                <template #actions>
                    <template v-if="listSearch?.label">
                        <ListSearch :label="listSearch.label" :words="listSearch.words" @search="search" />
                    </template>
                    <HeaderActions :actions="layout.actions" @dialog="openDialog" />
                </template>
            </PageHeader>
            <template v-if="layout.views.length > 0"><PageViews :views="layout.views" /></template>
            <template v-if="layout.filters.length > 0"><PageFilters :filters="layout.filters" /></template>
        </template>
        <template #list>
            <template v-if="layout.rows.length === 0 && isSearched && listSearch">
                <EmptyState :title="listSearch.noMatch" data-list-page-no-match>
                    <Button size="small" @click="search(null)">{{ listSearch.clearLabel }}</Button>
                </EmptyState>
            </template>
            <template v-else-if="layout.rows.length === 0">
                <EmptyState v-bind="layout.empty" data-list-page-empty>
                    <template v-if="primary">
                        <HeaderActions :actions="primaryOnly" is-call-to-action @dialog="openDialog" />
                    </template>
                </EmptyState>
            </template>
            <template v-else>
                <template v-if="layout.note">
                    <p class="px-4 py-2 text-small text-text-3" data-list-page-note>{{ layout.note }}</p>
                </template>
                <ul role="list" data-list-page-items>
                    <template v-for="row in layout.rows" :key="row.key">
                        <li><component :is="rowComponent" :item="row" :selected="row.key === layout.selectedKey" /></li>
                    </template>
                </ul>
                <template v-if="pager.lastPage > 1">
                    <ListPager v-bind="pager" />
                </template>
            </template>
        </template>
        <template v-if="hasReader" #reader>
            <slot name="reader">
                <template v-if="start">
                    <ReaderStart v-bind="start">
                        <template v-if="primary">
                            <HeaderActions :actions="primaryOnly" is-call-to-action @dialog="openDialog" />
                        </template>
                    </ReaderStart>
                </template>
            </slot>
        </template>
    </ListReaderLayout>
    </template>
    <template v-for="form in layout.forms" :key="form.name">
        <CreationDialog :ref="(dialog) => (forms[form.name] = dialog as CreationDialogHandle | null)" :form="form" />
    </template>
</template>
