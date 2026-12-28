<script setup lang="ts">
import { vAutoAnimate } from "@formkit/auto-animate/vue";
import LoadMoreButton from "@components/button/LoadMoreButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import ProcessPanelCard from "@components/list/ProcessPanelCard.vue";
import { LIST_MOTION } from "@shared/listMotion";
import { usePanelListPages } from "@shared/usePanelListPages";
import type { ProcessListData } from "@/generated/types/core";

/**
 * The processes of agents, in the settings and beside a chat: how many places are taken, and below it what runs, what
 * waits and what ended, each a card from edge to edge that opens in place. A row glides to its new place, and the older
 * ones are read a page at a time.
 */

// ----------[ Setup ]----------

defineProps<{
    processes: ProcessListData;
}>();

defineOptions({
    inheritAttrs: false,
});

const ENDED = "ended";

// ----------[ Composables ]----------

const { showOlder } = usePanelListPages(() => [], "processes");
</script>

<template>
    <section class="@container pb-4" data-process-list>
        <p class="px-4 py-2.5 text-small text-text-3 tabular-nums" data-process-slots>{{ processes.slots }}</p>
        <ul v-auto-animate="LIST_MOTION" role="list" class="m-0 list-none p-0">
            <template v-for="item in processes.items" :key="item.id">
                <li class="border-t border-line last:border-b">
                    <ProcessPanelCard :item="item" :is-opened="item.id === processes.openedId" />
                </li>
            </template>
        </ul>
        <template v-if="processes.items.length === 0">
            <EmptyState density="panel" icon="command" :title="processes.emptyText" />
        </template>
        <template v-if="processes.hasOlder">
            <LoadMoreButton data-process-list-older @click="showOlder(ENDED)" />
        </template>
    </section>
</template>
