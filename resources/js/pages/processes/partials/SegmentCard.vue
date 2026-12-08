<script setup lang="ts">
import type { SegmentOutputData, SegmentSnapshotData, ProblemData } from "@generated/types/processes";
import { computed } from "vue";
import { Form } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import FormErrors from "@components/form/FormErrors.vue";
import { reassessSegmentOutput } from "@generated/routes/processes";
import SegmentOutput from "./SegmentOutput.vue";
import ProblemList from "./ProblemList.vue";

/**
 * One segment of a run with its four observations as text: lifecycle with its own end, capture, the reader's reading
 * and the result. A pass, findings or allowed-empty label shows only with a receipt; otherwise the result is
 * unavailable with every problem. Progress is never a guessed percent.
 */
const props = defineProps<{
    runId: string;
    segment: SegmentSnapshotData;
    outputs: SegmentOutputData[];
    problems: ProblemData[];
    evidenceOnly: boolean;
}>();

const result = computed(() => {
    if (props.evidenceOnly) {
        return "evidence only";
    }
    if (props.segment.receiptId !== null) {
        return `${props.segment.outcome} (receipt ${props.segment.receiptId})`;
    }

    return props.segment.resultId === null ? "result unavailable: not assessed" : "result unavailable";
});
const exitText = computed(() => {
    if (props.segment.receiptId !== null || props.segment.problems.length === 0) {
        return "";
    }

    return `Process ${props.segment.end}. Output could not be interpreted.`;
});
</script>

<template>
    <article class="flex flex-col gap-1" :aria-label="`Segment ${segment.operation}`">
        <h3>{{ segment.operation }}</h3>
        <p>Status: {{ segment.lifecycle }}, ended by {{ segment.end }}</p>
        <template v-if="segment.capture === 'removed'">
            <p>Output removed</p>
        </template>
        <p>
            Output {{ segment.capture }}, after {{ segment.elapsedSeconds }} seconds: {{ JSON.stringify(segment.bytes) }} bytes
        </p>
        <p>Reading: {{ segment.reading }}</p>
        <p>Result: {{ result }}</p>
        <Form v-if="!evidenceOnly && segment.lifecycle === 'ended' && !segment.isOutputLost"
            v-bind="reassessSegmentOutput.form({ run: runId, segment: segment.id })" v-slot="{ processing, errors }">
            <Button type="submit" variant="bordered" :pending="processing">Reassess output</Button>
            <FormErrors :errors="errors" />
        </Form>
        <template v-if="exitText !== ''">
            <p>{{ exitText }}</p>
        </template>
        <template v-if="problems.length > 0">
            <ProblemList :problems="problems" />
        </template>
        <template v-if="segment.latestLine !== null">
            <p>
                Latest: <code>{{ segment.latestLine }}</code>
            </p>
        </template>
        <template v-if="outputs.length === 0 && segment.capture !== 'removed'">
            <p class="text-text-3">No output yet. Status {{ segment.lifecycle }}, ended by {{ segment.end }}.</p>
        </template>
        <template v-for="output in outputs" :key="output.stream">
            <SegmentOutput :output="output" />
        </template>
    </article>
</template>
