<script setup lang="ts">
import HistoryEntry from "./partials/HistoryEntry.vue";
import MetaLine from "./partials/MetaLine.vue";
import { dateTime } from "@shared/format";
import { InfiniteScroll, router, useProp } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import type { TaskPageTargetData, TaskProofsData } from "@generated/types/tasks";

/**
 * A task's Proofs tab: each check with what it checked, its outcome or that it waits for its result, its run, who
 * asked for it and the receipt it was bound to, newest first, each older page added below on request. It reads the
 * page's own proofs prop: pending while it loads, unavailable when the read came back empty, and a task with no proofs
 * says so.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target?: TaskPageTargetData }>();

const { value: page, loading, loaded } = useProp<TaskProofsData | null>("proofs");
const refused = ref(false);
const taskNumber = computed(() => props.target?.number);

watch(taskNumber, () => {
    refused.value = false;
});

const status = computed<"pending" | "unavailable" | "empty" | "shown" | "unread">(() => {
    if (loading.value) return "pending";
    if (refused.value) return "unavailable";
    if (!loaded.value) return "unread";
    if (!page.value) return "unavailable";
    return page.value.proofs.length === 0 ? "empty" : "shown";
});

/**
 * Reads the proofs again, only while the same task is open; a refusal clears what was shown.
 */
function retry(): void {
    const number = taskNumber.value;
    router.reload({
        only: ["proofs"],
        preserveErrors: true,
        onHttpException: (response) => {
            if (number !== taskNumber.value || response.status !== 403) return;
            refused.value = true;
            router.replaceProp("proofs", null);
            return false;
        },
    });
}
</script>

<template>
    <div class="flex flex-col gap-2">
        <p v-if="status === 'pending'" class="text-body text-text-3" aria-busy="true">Loading proofs</p>
        <div v-else-if="status === 'unavailable'" class="flex items-center gap-2">
            <p class="text-body text-text-3">These proofs are not available</p>
            <Button size="small" variant="bordered" @click="retry">Try again</Button>
        </div>
        <p v-else-if="status === 'empty'" class="text-body text-text-3">No proofs yet</p>
        <InfiniteScroll
            v-if="page && !refused"
            data="proofs"
            manual
            only-next
            preserve-url
            as="ol"
            class="flex flex-col gap-2"
            aria-label="Proofs"
        >
            <template v-for="proof in page.proofs" :key="proof.id">
                <HistoryEntry class="text-small">
                    <span class="font-medium text-text-2 [overflow-wrap:anywhere]">{{ proof.operation }}</span>
                    <span class="text-text-2">{{
                        proof.outcome === undefined ? "Waiting for its result" : `Outcome: ${proof.outcome}`
                    }}</span>
                    <MetaLine size="inherit">
                        <span class="tabular-nums">Run {{ proof.runNumber }}</span>
                        <span>{{ proof.authorType }} {{ proof.authorId }}</span>
                        <time :datetime="proof.registeredAt">{{ dateTime(proof.registeredAt) }}</time>
                    </MetaLine>
                    <span class="text-text-3">{{
                        proof.receiptId === undefined
                            ? `Process run ${proof.processRunId}, no receipt yet`
                            : `Receipt ${proof.receiptId}`
                    }}</span>
                </HistoryEntry>
            </template>
            <template #next="{ fetch, hasMore, loading: fetching }">
                <template v-if="hasMore">
                    <div>
                        <Button size="small" variant="bordered" :pending="fetching" @click="fetch">
                            Show older proofs
                        </Button>
                    </div>
                </template>
            </template>
        </InfiniteScroll>
    </div>
</template>
