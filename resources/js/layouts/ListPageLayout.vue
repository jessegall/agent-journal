<script setup lang="ts">
import { computed, ref, useSlots } from "vue";
import CreationDialog from "@components/dialog/CreationDialog.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import ListPager from "@components/list/ListPager.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import ListReaderLayout from "@layouts/ListReaderLayout.vue";
import PageFilters from "@components/list/PageFilters.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import PageViews from "@components/list/PageViews.vue";
import ReaderStart from "@components/reader/ReaderStart.vue";
import type {
    ListFiltersData,
    ListFrameData,
    ListPageItemData,
    ListResultsData,
    PageActionData,
} from "@/generated/types/core";
import { pageComponent } from "./pageComponents";

/**
 * A list page, drawn from the layout its page object sends: header, actions, views, filters, rows (default or
 * the page's own row component), empty state, pager, and the reader beside the list. A creation form its frame sends
 * opens as a dialog when an action names it; any other dialog an action names is handed to the page.
 */
// The page's own attributes, such as its data marker, go on the list.
defineOptions({ inheritAttrs: false });

const props = defineProps<{
    results: ListResultsData;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
    isReaderShown?: boolean;
    readerWidth?: "settings" | "unrestricted";
    /** The page's own props, handed to the component the page names for its slot. */
    pageProps?: Record<string, unknown>;
}>();
const emit = defineEmits<{ dialog: [action: PageActionData] }>();

defineSlots<{ reader?: () => unknown; row?: (props: { item: ListPageItemData; selected: boolean }) => unknown }>();

const slots = useSlots();

// The creation form the chosen action opens; none while no dialog is open.
const openForm = ref<string | null>(null);
const shownForm = computed(() => props.frame.forms.find((form) => form.dialog === openForm.value));

function openDialog(action: PageActionData): void {
    const named = props.frame.forms.some((form) => form.dialog === action.dialog);

    if (named) {
        openForm.value = action.dialog;

        return;
    }

    emit("dialog", action);
}

// The parts of the layout the template draws, each by its own name.
const pager = computed(() => props.results.pager);
const start = computed(() => props.frame.start);
const primary = computed(() => props.frame.actions.primary);
// Paging and filtering read only what they change; the frame and the selected row stay as they are.
const PAGING_ONLY = ["results"];
const FILTERING_ONLY = ["results", "filters"];

const itemComponent = computed(() => {
    const named = props.frame.itemComponent;

    return named === undefined ? ListPageItem : pageComponent(named);
});
// The child page's component the backend names for the reader slot, drawn with the page's own props.
const slotComponent = computed(() => {
    const named = props.frame.slotComponent;

    return named === undefined ? null : pageComponent(named);
});
// Slots are not reactive, so whether the page fills the reader is asked on each render.
function hasReader(): boolean {
    return slotComponent.value !== null || start.value !== undefined || slots.reader !== undefined;
}
/**
 * The empty state's one call to action: the primary action alone, as a single button without its options, led by a
 * plus when the action brings no icon of its own.
 */
const primaryOnly = computed(() => ({ primary: callToAction(primary.value), secondary: [], menu: [], menuLabel: "" }));

function callToAction(action: PageActionData | null | undefined): PageActionData | undefined {
    return action ? { ...action, icon: action.icon ?? "plus", options: [], optionsLabel: null } : undefined;
}
</script>

<template>
    <template v-if="results.isBlank && !isReaderShown">
        <div class="relative h-full" v-bind="$attrs" data-list-page data-list-page-blank>
            <EmptyState v-bind="frame.empty" fill data-list-page-empty>
                <template v-if="primary">
                    <HeaderActions :actions="primaryOnly" is-call-to-action @dialog="openDialog" />
                </template>
            </EmptyState>
        </div>
    </template>
    <template v-else>
    <ListReaderLayout :narrow-shows="isReaderShown ? 'reader' : 'list'" :back="{ href: filters.listHref, label: frame.title }"
        :reader-width="readerWidth" v-bind="$attrs" data-list-page>
        <template #top>
            <PageHeader :title="frame.title" :count="results.total">
                <template #actions>
                    <HeaderActions :actions="frame.actions" @dialog="openDialog" />
                </template>
            </PageHeader>
            <template v-if="frame.views.length > 0"><PageViews :views="frame.views" /></template>
        </template>
        <template #list>
            <!-- The filters belong to the list: they stay above its rows and never push the reader beside it down. -->
            <template v-if="filters.choices.length > 0">
                <PageFilters :filters="filters.choices" :only="FILTERING_ONLY" class="sticky top-0 z-10 bg-bg" />
            </template>
            <template v-if="results.items.length === 0">
                <EmptyState v-bind="frame.empty" data-list-page-empty>
                    <template v-if="primary">
                        <HeaderActions :actions="primaryOnly" is-call-to-action @dialog="openDialog" />
                    </template>
                </EmptyState>
            </template>
            <template v-else>
                <template v-if="frame.note">
                    <p class="px-4 py-2 text-small text-text-3" data-list-page-note>{{ frame.note }}</p>
                </template>
                <ul role="list" data-list-page-items>
                    <template v-for="row in results.items" :key="row.key">
                        <li>
                            <slot name="row" :item="row" :selected="row.key === selectedKey">
                                <component :is="itemComponent" :item="row" :selected="row.key === selectedKey" />
                            </slot>
                        </li>
                    </template>
                </ul>
                <template v-if="pager.lastPage > 1">
                    <ListPager v-bind="pager" :only="PAGING_ONLY" />
                </template>
            </template>
        </template>
        <template v-if="hasReader()" #reader>
            <slot name="reader">
                <template v-if="slotComponent">
                    <component :is="slotComponent" v-bind="pageProps" />
                </template>
                <template v-else-if="start">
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
    <template v-if="shownForm">
        <CreationDialog :form="shownForm" @close="openForm = null" />
    </template>
</template>
