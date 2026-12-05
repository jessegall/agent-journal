<script setup lang="ts">
import HistoryEntry from "./partials/HistoryEntry.vue";
import MetaLine from "./partials/MetaLine.vue";
import { dateTime } from "@shared/format";
import { InfiniteScroll } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import type { TaskProofsData } from "@generated/types/tasks";

/**
 * A task's Proofs tab: each check with what it checked, its outcome or that it waits for its result, its run, who
 * asked for it and the receipt it was bound to, newest first, each older page added below on request. A task with no
 * proofs says so.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ proofs: TaskProofsData }>();
</script>

<template>
    <div class="flex flex-col gap-2">
        <template v-if="proofs.proofs.length === 0">
            <p class="text-body text-text-3">No proofs yet</p>
        </template>
        <InfiniteScroll data="proofs" manual only-next preserve-url as="ol" class="flex flex-col gap-2" aria-label="Proofs">
            <template v-for="proof in proofs.proofs" :key="proof.id">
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
            <template #next="{ fetch, hasMore, loading }">
                <template v-if="hasMore">
                    <div>
                        <Button size="small" variant="bordered" :pending="loading" @click="fetch">Show older proofs</Button>
                    </div>
                </template>
            </template>
        </InfiniteScroll>
    </div>
</template>
