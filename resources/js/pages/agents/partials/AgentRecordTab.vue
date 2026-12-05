<script setup lang="ts">
import { InfiniteScroll, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import ListSkeleton from "@components/list/ListSkeleton.vue";
import SearchField from "@components/form/SearchField.vue";
import type { AgentRecordListData, AgentItemPageData } from "@/generated/types/agents";
import type { AgentPageTargetData } from "@/generated/types/core";

/**
 * A tab of an agent's page that lists the records of one list, such as its tasks: the page sends the first page,
 * Inertia's infinite scroll adds the next as the list reaches its end, and a search starts the list over.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: AgentPageTargetData; list: AgentRecordListData; records: AgentItemPageData }>();

const words = ref("");

const items = computed(() => props.records.items);
const total = computed(() => props.records.total);
const searching = computed(() => words.value.trim() !== "");
const closingLine = computed(() =>
    searching.value ? `${items.value.length} of ${total.value} ${props.list.label.toLowerCase()}` : `All ${total.value} ${props.list.label.toLowerCase()}`,
);

/** Reads the first page again with the words searched for, replacing the pages read so far. */
function search(searched: string): void {
    words.value = searched;
    router.reload({
        only: ["records"],
        data: { search: searched.trim() || undefined, page: undefined },
        reset: ["records"],
    });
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
        <InfiniteScroll data="records" only-next preserve-url as="ul" class="flex flex-col">
            <template v-for="row in items" :key="row.key">
                <li><ListPageItem :item="row" :selected="false" /></li>
            </template>
            <template #loading>
                <ListSkeleton :label="`Loading more ${list.label.toLowerCase()}`" />
            </template>
        </InfiniteScroll>
        <template v-if="items.length >= total && (searching || items.length > 1)">
            <p class="px-1 text-meta text-text-4" data-agent-records-count>{{ closingLine }}</p>
        </template>
    </div>
</template>
