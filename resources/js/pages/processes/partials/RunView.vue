<script setup lang="ts">
import FormErrors from "@components/form/FormErrors.vue";
import ConfirmAction from "@components/dialog/ConfirmAction.vue";
import Button from "@components/button/Button.vue";
import type { RunWindowData } from "@generated/types/processes";
import { cleanRun, revokeOutcome, stopLeftovers, stopRun, verifyRestoredOutput } from "@generated/routes/processes";
import ReceiptRecovery from "@components/form/ReceiptRecovery.vue";
import { useKeyedForm } from "@shared/keyedPost";
import { Form, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import SegmentCard from "./SegmentCard.vue";

/**
 * One run with every segment as a card, a native segment of the run's layout page. The page is read again on every live change of the run, so what it shows is the
 * stored state, never a guess; a stop button ends the run's further segments.
 */
const data = defineProps<RunWindowData>();

const page = usePage<{ errors: Record<string, string> }>();
const refused = ref("");
const refusal = computed(() => refused.value || page.props.errors.review);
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

const cleaning = useKeyedForm();
const restoring = useKeyedForm();
const stopping = useKeyedForm();

function clean(): void {
    if (cleaning.uncertain.value !== undefined) {
        void cleaning.retry();

        return;
    }

    if (cleaning.busy.value) {
        return;
    }

    if (!window.confirm(`Remove ${storedBytes.value} bytes of stored output from this run? Its segments stay listed.`)) {
        return;
    }

    cleaning.send(cleanRun({ run: data.snapshot.runId }), {}, { onRefused: (reason) => (refused.value = reason ?? "") });
}

const revocation = useForm({});

function revokeOutcomeAccess(): void {
    revocation.submit(revokeOutcome({ run: data.snapshot.runId }), { preserveScroll: true });
}

const isOutputMissing = computed(() => data.snapshot.segments.some((segment) => segment.isOutputLost));

function confirmRestoredOutput(): void {
    if (restoring.uncertain.value !== undefined) {
        void restoring.retry();

        return;
    }

    if (restoring.busy.value) {
        return;
    }

    restoring.send(
        verifyRestoredOutput({ run: data.snapshot.runId }),
        {},
        { onRefused: (reason) => (refused.value = reason ?? "") },
    );
}

function stop(): void {
    if (stopping.uncertain.value !== undefined) {
        void stopping.retry();

        return;
    }

    if (stopping.busy.value) {
        return;
    }

    isStopRequested.value = true;
    stopping.send(
        stopRun({ run: data.snapshot.runId }),
        {},
        {
            onRefused: (reason) => {
                isStopRequested.value = false;
                refused.value = reason ?? "";
            },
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
        <template v-if="refusal">
            <p role="alert">{{ refusal }}</p>
        </template>
        <template v-if="running">
            <Button variant="bordered" :disabled="isStopRequested || stopping.busy.value" @click="stop">
                {{ isStopRequested ? "Stopping…" : "Stop this run" }}
            </Button>
            <ReceiptRecovery :action="stopping" />
        </template>
        <template v-else>
            <Button variant="bordered" :disabled="cleaning.busy.value" @click="clean">
                Remove stored output ({{ storedBytes }} bytes)
            </Button>
            <ReceiptRecovery :action="cleaning" />
            <template v-if="isOutputMissing">
                <Button variant="bordered" :disabled="restoring.busy.value" @click="confirmRestoredOutput">
                    Check output restored to the disk
                </Button>
                <ReceiptRecovery :action="restoring" />
            </template>
        </template>
        <Form v-if="data.snapshot.lifecycle === 'lost'" v-bind="stopLeftovers.form({ run: data.snapshot.runId })"
            v-slot="{ processing, errors }">
            <Button type="submit" variant="bordered" :pending="processing">Stop leftover processes</Button>
            <FormErrors :errors="errors" />
        </Form>
        <ConfirmAction
            v-if="!running && data.snapshot.mode !== 'evidence'"
            label="Revoke outcome access"
            question="Revoke access to this run’s outcome?"
            confirm-label="Revoke"
            :pending="revocation.processing"
            @confirm="revokeOutcomeAccess"
        />
        <template v-for="segment in data.snapshot.segments" :key="segment.id">
            <SegmentCard
                :run-id="data.snapshot.runId"
                :segment="segment"
                :outputs="data.outputs[segment.id] ?? []"
                :problems="data.problems[segment.id] ?? []"
                :evidence-only="data.snapshot.mode === 'evidence'"
            />
        </template>
    </div>
</template>
