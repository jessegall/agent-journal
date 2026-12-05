<script setup lang="ts">
import { InfiniteScroll } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import type { ProblemAction, ProblemConsoleData, ProblemListItemData } from "@generated/types/problems";
import ProblemItem from "./ProblemItem.vue";
import type { ProblemHistory } from "./problemTypes";

/**
 * One opened group of the console's history: its problems, with each further page added below them; Fixed offers the
 * earlier fixes, Ignored shows them all again.
 */
defineProps<{
    history: ProblemConsoleData;
    view: ProblemHistory;
    busy: boolean;
    scrollRequest: { data: Record<string, string | number | boolean>; preserveErrors: boolean };
}>();

const emit = defineEmits<{ act: [action: ProblemAction, problem?: ProblemListItemData]; read: [view: ProblemHistory] }>();
</script>

<template>
    <template v-if="view.section === 'fixed'">
        <p class="m-0 text-meta text-text-3">{{ view.older ? "Earlier" : "Today" }}</p>
    </template>
    <InfiniteScroll data="problemHistory" manual only-next preserve-url :params="scrollRequest">
        <template v-for="problem in history.items" :key="problem.id">
            <div :data-problem-id="problem.id">
                <ProblemItem
                    :problem="problem"
                    :section="history.section"
                    :busy="busy"
                    @act="emit('act', $event, problem)"
                />
            </div>
        </template>
        <template #next="{ fetch, hasMore, loading }">
            <template v-if="hasMore">
                <div class="pb-3">
                    <Button size="sm" :disabled="loading" @click="fetch">More</Button>
                </div>
            </template>
        </template>
    </InfiniteScroll>
    <div class="flex gap-2 pb-3">
        <template v-if="view.section === 'fixed' && !view.older">
            <Button size="sm" @click="emit('read', { section: 'fixed', older: true })">Earlier fixes</Button>
        </template>
        <template v-if="view.section === 'ignored'">
            <Button size="sm" :disabled="busy" @click="emit('act', 'show-all')">Show them again</Button>
        </template>
    </div>
</template>
