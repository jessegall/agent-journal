<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import ListEndLoader from "@components/list/ListEndLoader.vue";
import ListPageRow from "@components/list/ListPageRow.vue";
import ListSearch from "@components/list/ListSearch.vue";
import type { AgentRecordListData, AgentRecordPageData } from "@/generated/types/agents";
import type { AgentPageTargetData, ListPageItemData } from "@/generated/types/core";

/**
 * A tab of an agent's page that lists the records of one list, such as its tasks: the page sends the first page, and
 * searching or scrolling to the end reloads only the records, with the words and the page number in the address.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: AgentPageTargetData; list: AgentRecordListData; records: AgentRecordPageData }>();

const words = ref("");
const rows = ref<ListPageItemData[]>([...props.records.items]);
const page = ref(1);
const isLoading = ref(false);

const total = computed(() => props.records.total);
const hasMore = computed(() => rows.value.length < total.value);
const searching = computed(() => words.value.trim() !== "");
const closingLine = computed(() =>
    searching.value ? `${rows.value.length} of ${total.value} ${props.list.label.toLowerCase()}` : `All ${total.value} ${props.list.label.toLowerCase()}`,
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
    (records) => (rows.value = page.value === 1 ? [...records.items] : [...rows.value, ...records.items]),
);

/** Reads the first page again with the words searched for. */
function search(searched: string): void {
    words.value = searched;
    readPage(1);
}
</script>

<template>
    <div class="flex flex-col gap-2" :data-agent-records="list.key">
        <ListSearch :label="`Search ${list.label.toLowerCase()}`" :words="words" @search="search" />
        <template v-if="rows.length === 0">
            <p class="px-1 py-3 text-small text-text-3" data-agent-records-empty>
                {{ searching ? `Nothing matches "${words.trim()}"` : list.emptyNotice }}
            </p>
        </template>
        <ul class="flex flex-col">
            <template v-for="row in rows" :key="row.key">
                <li><ListPageRow :item="row" :selected="false" /></li>
            </template>
        </ul>
        <template v-if="hasMore">
            <ListEndLoader :is-loading="isLoading" automatic @load="readPage(page + 1)" />
        </template>
        <template v-else-if="searching || rows.length > 1">
            <p class="px-1 text-meta text-text-4" data-agent-records-count>{{ closingLine }}</p>
        </template>
    </div>
</template>
