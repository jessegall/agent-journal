<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Select from "@components/form/Select.vue";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import TitledSection from "@components/display/TitledSection.vue";
import type { FormData } from "@shared/CoreTypes";
import { keyedPost } from "@shared/keyedPost";
import { computed, ref, watch } from "vue";
import type { ScriptScenario, ScriptTestPanelData } from "@generated/types/scripts";

const props = defineProps<{
    panel: ScriptTestPanelData;
    form: FormData;
    workingVersion: number;
    canRun: boolean;
    source: string;
}>();
const emit = defineEmits<{ selectLine: [line: number] }>();
const protocols = computed(() => Object.keys(props.panel.recordings).map((value) => ({ value, label: value })));
const protocol = ref<string | null>(protocols.value[0]?.value ?? null);
const recordings = computed(() => (props.panel.recordings[protocol.value ?? ""] ?? [])
    .map((value) => ({ value, label: value })));
const recording = ref<string | null>(recordings.value[0]?.value ?? null);
const runId = ref<string | null>(null);
const run = computed(() => props.panel.runs.find((run) => run.id === runId.value) ?? props.panel.runs[0]);
const earlierRuns = computed(() => props.panel.runs.map((run, index) => ({
    value: run.id,
    label: `Run ${props.panel.runs.length - index} · working version ${run.workingVersion}`,
})));
const notice = ref("");
const isSubmitting = ref(false);

watch(protocol, () => {
    recording.value = recordings.value[0]?.value ?? null;
});

function runSelected(): void {
    if (protocol.value === null || recording.value === null) {
        return;
    }

    runTest({
        protocol: protocol.value,
        steps: [{
            trigger: recording.value,
            payload: "{}",
            expectedCommands: [],
            expectedExit: 0,
            reads: [],
            commandResults: [],
            expectsRefusal: false,
        }],
    });
}

function runTest(scenario: ScriptScenario): void {
    if (!props.canRun) return;

    notice.value = "";
    isSubmitting.value = true;
    keyedPost(props.form.url, { workingVersion: props.workingVersion, scenario }, crypto.randomUUID(), {
        onAccepted: (flash) => {
            if (typeof flash.scriptTestRun === "string") {
                runId.value = flash.scriptTestRun;
            }
        },
        onRefused: (reason) => (notice.value = reason ?? "The test did not start."),
        onUncertain: () => (notice.value = "The journal did not answer."),
        onFinish: () => (isSubmitting.value = false),
    }, ["tests"]);
}

function cancel(address: string): void {
    keyedPost(address, {}, crypto.randomUUID(), {
        onRefused: (reason) => (notice.value = reason ?? "The test could not be cancelled."),
        onUncertain: () => (notice.value = "The journal did not answer."),
    }, ["tests"]);
}

function receiptStatus(admitted: boolean, response: boolean | null): string {
    if (!admitted) return "Refused by the profile";
    if (response === null) return "No response supplied";
    return response ? "Passed" : "Failed";
}

</script>

<template>
    <TitledSection title="Test script">
        <div class="flex flex-wrap gap-2">
            <Select v-model="protocol" :options="protocols" aria-label="Driver protocol" />
            <Select v-model="recording" :options="recordings" aria-label="Recorded hook" />
            <Button :disabled="!canRun || isSubmitting || recording === null" @click="runSelected">{{ form.sendLabel }}</Button>
        </div>
        <p v-if="notice" role="status">{{ notice }}</p>
        <template v-if="run">
            <Select
                :model-value="run.id"
                :options="earlierRuns"
                aria-label="Test run"
                @update:model-value="runId = $event"
            />
            <p v-if="run.isCancelled" role="status">Test cancelled.</p>
            <div v-else-if="run.results.length < run.stepCount" class="flex items-center gap-2">
                <p role="status">Test running.</p>
                <Button @click="cancel(run.cancelAddress)">Cancel</Button>
            </div>
            <Button v-if="run.isCancelled || run.results.length === run.stepCount" :disabled="!canRun || isSubmitting"
                @click="runTest(run.scenario)">Run again</Button>
            <ol>
                <li v-for="result in run.results" :key="result.ordinal" class="py-2">
                    <div class="flex items-center justify-between gap-2">
                        <span><OutcomeMark :tone="result.matches ? 'success' : 'danger'" /> {{ result.trigger }}</span>
                        <Button
                            v-if="result.line !== null && run.source === source"
                            @click="emit('selectLine', result.line)"
                        >Line {{ result.line }}</Button>
                    </div>
                    <p>{{ result.matches ? "Matched" : "Did not match" }}</p>
                    <ul v-if="result.receipts.length">
                        <li v-for="(receipt, index) in result.receipts" :key="index">
                            {{ receipt.command }} · {{ receiptStatus(receipt.isAdmitted, receipt.response) }}
                        </li>
                    </ul>
                    <pre v-if="result.stdout || result.stderr" class="whitespace-pre-wrap">{{ result.stdout }}{{ result.stderr }}</pre>
                </li>
            </ol>
            <pre v-if="run.source !== source" class="whitespace-pre-wrap">{{ run.source }}</pre>
        </template>
    </TitledSection>
</template>
