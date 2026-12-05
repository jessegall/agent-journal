<script setup lang="ts">
import Button from "@components/button/Button.vue";
import type { RunWindowData } from "@generated/types/processes";
import { cleanRun, stopRun, verifyRestoredOutput } from "@generated/routes/processes";
import { router, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import SegmentCard from "./SegmentCard.vue";

/**
 * One run with every segment as a card, a native segment of the run's layout page. The page is read again on every live change of the run, so what it shows is the
 * stored state, never a guess; a stop button ends the run's further segments.
 */
const data = defineProps<RunWindowData>();

const page = usePage<{ errors: Record<string, string> }>();
const refusal = computed(() => page.props.errors.review ?? "");
const running = computed(() => data.snapshot.isRunning);

/**
 * A stop asked for and taken by the server reads Stopping until the run reports it stopped; a refused stop clears it.
 */
const isStopRequested = ref(false);

const storedBytes = computed(() =>
    data.snapshot.segments.reduce(
        (total, segment) => total + Object.values(segment.bytes).reduce((sum, bytes) => sum + bytes, 0),
        0,
    ),
);

function clean(): void {
    if (!window.confirm(`Remove ${storedBytes.value} bytes of stored output from this run? Its segments stay listed.`)) {
        return;
    }
    router.post(
        cleanRun.url({ run: data.snapshot.runId }),
        {},
        {
            headers: { "Idempotency-Key": crypto.randomUUID() },
            preserveScroll: true,
        },
    );
}

const isOutputMissing = computed(() => data.snapshot.segments.some((segment) => segment.isOutputLost));

function checkRestoredOutput(): void {
    router.post(
        verifyRestoredOutput.url({ run: data.snapshot.runId }),
        {},
        {
            headers: { "Idempotency-Key": crypto.randomUUID() },
            preserveScroll: true,
        },
    );
}

function stop(): void {
    router.post(
        stopRun.url({ run: data.snapshot.runId }),
        {},
        {
            headers: { "Idempotency-Key": crypto.randomUUID() },
            preserveScroll: true,
            onStart: () => (isStopRequested.value = true),
            onError: () => (isStopRequested.value = false),
        },
    );
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <template v-if="data.snapshot.mode === 'evidence'">
            <p>A sample run: it shows what the command does and gives no result.</p>
        </template>
        <p>Status: {{ data.snapshot.lifecycle }}</p>
        <template v-if="data.stopReason !== null">
            <p>Stopped: {{ data.stopReason }}</p>
        </template>
        <template v-if="refusal !== ''">
            <p role="alert">{{ refusal }}</p>
        </template>
        <template v-if="running">
            <Button variant="bordered" :disabled="isStopRequested" @click="stop">
                {{ isStopRequested ? "Stopping…" : "Stop this run" }}
            </Button>
        </template>
        <template v-else>
            <Button variant="bordered" @click="clean"> Remove stored output ({{ storedBytes }} bytes) </Button>
            <template v-if="isOutputMissing">
                <Button variant="bordered" @click="checkRestoredOutput"> Check output restored to the disk </Button>
            </template>
        </template>
        <template v-for="segment in data.snapshot.segments" :key="segment.id">
            <SegmentCard
                :segment="segment"
                :outputs="data.outputs[segment.id] ?? []"
                :problems="data.problems[segment.id] ?? []"
                :evidence-only="data.snapshot.mode === 'evidence'"
            />
        </template>
    </div>
</template>
