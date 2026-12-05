<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import ListEndLoader from "@components/list/ListEndLoader.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import SearchField from "@components/form/SearchField.vue";
import type { AgentRecordListData, AgentItemPageData } from "@/generated/types/agents";
import type { AgentPageTargetData, ListPageItemData } from "@/generated/types/core";

/**
 * A tab of an agent's page that lists the records of one list, such as its tasks: the page sends the first page, and
 * searching or scrolling to the end reloads only the records, with the words and the page number in the address.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: AgentPageTargetData; list: AgentRecordListData; records: AgentItemPageData }>();

const words = ref("");
const items = ref<ListPageItemData[]>([...props.records.items]);
const page = ref(1);
const isLoading = ref(false);

const total = computed(() => props.records.total);
const hasMore = computed(() => items.value.length < total.value);
const searching = computed(() => words.value.trim() !== "");
const closingLine = computed(() =>
    searching.value ? `${items.value.length} of ${total.value} ${props.list.label.toLowerCase()}` : `All ${total.value} ${props.list.label.toLowerCase()}`,
);

function readPage(number: number): void {
    isLoading.value = true;
    page.value = number;
    router.reload({
        only: ["records"],
        data: { search: words.value.trim() || undefined, page: number > 1 ? number : undefined },
        onFinish: () => (isLoading.value = false),
    });
}

// The first page replaces the rows, a later one adds to them.
watch(
    () => props.records,
    (records) => (items.value = page.value === 1 ? [...records.items] : [...items.value, ...records.items]),
);

/** Reads the first page again with the words searched for. */
function search(searched: string): void {
    words.value = searched;
    readPage(1);
}
</script>

<template>
    <div class="flex flex-col gap-2" :data-agent-records="list.key">
        <SearchField
            v-model="words"
            inset
            :label="`Search ${list.label.toLowerCase()}`"
            :search-delay="300"
            data-list-search
            @search="search"
        />
        <template v-if="items.length === 0">
            <p class="px-1 py-3 text-small text-text-3" data-agent-records-empty>
                {{ searching ? `Nothing matches "${words.trim()}"` : list.emptyNotice }}
            </p>
        </template>
        <ul class="flex flex-col">
            <template v-for="row in items" :key="row.key">
                <li><ListPageItem :item="row" :selected="false" /></li>
            </template>
        </ul>
        <template v-if="hasMore">
            <ListEndLoader :is-loading="isLoading" automatic @load="readPage(page + 1)" />
        </template>
        <template v-else-if="searching || items.length > 1">
            <p class="px-1 text-meta text-text-4" data-agent-records-count>{{ closingLine }}</p>
        </template>
    </div>
</template>
