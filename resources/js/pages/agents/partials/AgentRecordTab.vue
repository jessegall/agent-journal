<script setup lang="ts">
import { InfiniteScroll, router, usePage } from "@inertiajs/vue3";
import { computed, onScopeDispose, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import { listenOnUserChannel } from "@shared/liveEvents";
import { onReconnected } from "@shared/retainedPages";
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

const page = usePage();
const words = ref(props.records.search);
const items = computed(() => props.records.items);
const total = computed(() => props.records.total);
const ready = computed(() => words.value.trim() === props.records.search);
let cancel: (() => void) | undefined;
const nextOptions = computed(() => {
    const expected = props.records.total;
    return {
        data: { search: props.records.search },
        onCancelToken: (token: { cancel: () => void }) => (cancel = token.cancel),
        onFinish: () => (cancel = undefined),
        onSuccess: () => {
            if (props.records.total !== expected) rebase();
        },
    };
});
const searching = computed(() => props.records.search !== "");
const isFirstPageOffered = computed(() => props.records.page > 1 && items.value.length <= 25);
const closingLine = computed(() =>
    searching.value ? `${items.value.length} of ${total.value} ${props.list.label.toLowerCase()}` : `All ${total.value} ${props.list.label.toLowerCase()}`,
);

function first(search: string): void {
    cancel?.();
    router.get(page.url, { search: search.trim(), page: 1 }, {
        only: ["records"],
        reset: ["records"],
        preserveScroll: true,
        preserveState: true,
        preserveErrors: true,
        onCancelToken: (token) => (cancel = token.cancel),
        onFinish: () => (cancel = undefined),
    });
}

function rebase(): void {
    first(props.records.search);
}

watch(() => props.records.search, (search) => (words.value = search));
onReconnected(rebase);
const stopChanges = listenOnUserChannel(props.list.changeEvent, rebase);
onScopeDispose(() => {
    stopChanges();
    cancel?.();
});
</script>

<template>
    <div class="flex flex-col gap-2" :data-agent-records="list.key">
        <SearchField
            v-model="words"
            inset
            :label="`Search ${list.label.toLowerCase()}`"
            :search-delay="300"
            data-list-search
            @search="first"
        />
        <template v-if="ready && items.length === 0">
            <p class="px-1 py-3 text-small text-text-3" data-agent-records-empty>
                {{ searching ? `Nothing matches "${words.trim()}"` : list.emptyNotice }}
            </p>
        </template>
        <template v-if="isFirstPageOffered">
            <Button variant="bare" @click="rebase">
                Start at first page
            </Button>
        </template>
        <InfiniteScroll
            v-if="ready && page.scrollProps?.records"
            :key="`${target.id}:${list.key}:${records.search}`"
            data="records"
            :params="nextOptions"
            only-next
            preserve-url
            as="ul"
            class="flex flex-col"
        >
            <template v-for="item in items" :key="item.key">
                <li><ListPageItem :item="item" :selected="false" /></li>
            </template>
            <template #loading>
                <ListSkeleton :label="'Loading more ' + list.label.toLowerCase()" />
            </template>
        </InfiniteScroll>
        <template v-if="ready && items.length >= total && (searching || items.length > 1)">
            <p class="px-1 text-meta text-text-4" data-agent-records-count>{{ closingLine }}</p>
        </template>
    </div>
</template>
