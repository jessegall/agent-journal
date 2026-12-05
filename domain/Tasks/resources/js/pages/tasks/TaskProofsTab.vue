<script setup lang="ts">
import HistoryEntry from "./partials/HistoryEntry.vue";
import MetaLine from "./partials/MetaLine.vue";
import RetryNotice from "@components/feedback/RetryNotice.vue";
import TaskHistorySkeleton from "./partials/TaskHistorySkeleton.vue";
import { dateTime } from "@shared/format";
import { onMounted, reactive, watch } from "vue";
import Button from "@components/button/Button.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { TaskProofData, TaskProofsData } from "@generated/types/tasks";
import { useRecordQuery } from "@shared/useRecordQuery";

/**
 * A task's Proofs tab: each check with what it checked, its outcome or that it waits for its result, its run, who
 * asked for it and the receipt it was bound to. It notifies loading, an empty read (No proofs yet), a failed read with
 * Retry, never claiming a check passed, and a refused read, which clears the rows.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ proofs: TaskProofsData | undefined }>();

const reload = useRecordQuery();
const state = reactive({
    proofs: [] as TaskProofData[],
    nextAfter: undefined as string | undefined,
    askedAfter: null as string | null,
    status: "idle" as "idle" | "loading" | "shown" | "failed" | "restricted",
});

watch(
    () => props.proofs,
    (page) => {
        if (page === undefined || page.after !== state.askedAfter) {
            return;
        }

        const known = new Set(state.proofs.map((proof) => proof.id));
        state.proofs =
            page.after === null
                ? [...page.proofs]
                : [...state.proofs, ...page.proofs.filter((proof) => !known.has(proof.id))];
        state.nextAfter = page.nextAfter;
        state.status = "shown";
    },
    { immediate: true },
);

function request(after: string | null): void {
    state.askedAfter = after;
    state.status = "loading";
    reload(after === null ? {} : { proofs_after: after }, {
        onNetworkError: () => {
            state.status = "failed";

            return false;
        },
        onHttpException: (response) => {
            const isRefused = response.status === 403 || response.status === 404;
            state.status = isRefused ? "restricted" : "failed";

            if (isRefused) {
                state.proofs = [];
            }

            return false;
        },
    });
}

onMounted(() => {
    if (state.status === "idle") {
        request(null);
    }
});
</script>

<template>
    <div class="flex flex-col gap-2">
        <SwitchCase :value="state.status">
            <template #restricted>
                <p class="text-body text-text-3">You can't read this task's proofs.</p>
            </template>
            <template #failed>
                <RetryNotice>
                    The proofs could not be read.
                    <template #action>
                        <Button size="small" variant="bordered" @click="request(state.askedAfter)">Retry</Button>
                    </template>
                </RetryNotice>
            </template>
            <template v-if="state.proofs.length === 0" #loading>
                <TaskHistorySkeleton label="Loading the proofs" proof />
            </template>
            <template v-if="state.proofs.length === 0" #shown>
                <p class="text-body text-text-3">No proofs yet</p>
            </template>
        </SwitchCase>
        <ol class="flex flex-col gap-2" aria-label="Proofs">
            <template v-for="proof in state.proofs" :key="proof.id">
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
        </ol>
        <template v-if="state.nextAfter !== undefined">
            <div>
                <Button
                    size="small"
                    variant="bordered"
                    :pending="state.status === 'loading'"
                    @click="request(state.nextAfter)"
                    >Show older proofs</Button
                >
            </div>
        </template>
    </div>
</template>
