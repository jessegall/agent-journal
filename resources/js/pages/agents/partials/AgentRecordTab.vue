<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import SearchField from "@components/form/SearchField.vue";
import ListEndLoader from "@components/list/ListEndLoader.vue";
import ListPageRow from "@components/list/ListPageRow.vue";
import type { AgentRecordListData } from "@/generated/types/agents";
import type { ListPageRowData } from "@/generated/types/core";
import { agentsAgentRecords, load, LoaderCancelled, LoaderFailed } from "@shared/loaders";

/**
 * One list tab of an agent's page, such as its tasks or chats: a search field, the rows read from the server a page at
 * a time as the list scrolls, and a closing line that counts them.
 */
const props = defineProps<{ agentId: string; list: AgentRecordListData }>();

const SEARCH_DELAY_MS = 250;

const words = ref("");
const rows = ref<ListPageRowData[]>([]);
const total = ref(0);
const page = ref(0);
const isLoading = ref(false);
let searchTimer: ReturnType<typeof setTimeout> | undefined;

const hasMore = computed(() => rows.value.length < total.value);
const searching = computed(() => words.value.trim() !== "");
const closingLine = computed(() =>
    searching.value ? `${rows.value.length} of ${total.value} ${props.list.label.toLowerCase()}` : `All ${total.value} ${props.list.label.toLowerCase()}`,
);

async function readPage(number: number): Promise<void> {
    isLoading.value = true;

    try {
        const read = await load(agentsAgentRecords, { agentId: props.agentId, list: props.list.key, search: words.value, page: number });

        if (read.status !== "ok") {
            return;
        }

        rows.value = number === 1 ? read.value.rows : [...rows.value, ...read.value.rows];
        total.value = read.value.total;
        page.value = number;
    } catch (error) {
        if (!(error instanceof LoaderCancelled) && !(error instanceof LoaderFailed)) {
            throw error;
        }
    } finally {
        isLoading.value = false;
    }
}

watch(words, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => void readPage(1), SEARCH_DELAY_MS);
});

onMounted(() => void readPage(1));
</script>

<template>
    <div class="flex flex-col gap-2" :data-agent-records="list.key">
        <SearchField v-model="words" :label="`Search ${list.label.toLowerCase()}`" :placeholder="`Search ${list.label.toLowerCase()}`" />
        <template v-if="page > 0 && rows.length === 0">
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
