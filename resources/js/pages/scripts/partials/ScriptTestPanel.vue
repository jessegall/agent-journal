<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Select from "@components/form/Select.vue";
import Icon from "@components/icon/Icon.vue";
import StatusBanner from "@components/feedback/StatusBanner.vue";
import { fillText } from "@shared/fillText";
import type { FormData } from "@shared/CoreTypes";
import { keyedPost } from "@shared/keyedPost";
import { computed, ref, watch } from "vue";
import type { ScriptScenario, ScriptTestPanelData } from "@generated/types/core";

const props = defineProps<{
    panel: ScriptTestPanelData;
    form: FormData;
    workingVersion: number;
    canRun: boolean;
    source: string;
    texts: Record<string, string>;
}>();
const emit = defineEmits<{ selectLine: [line: number] }>();
const protocols = computed(() => Object.keys(props.panel.recordings).map((value) => ({ value, label: value })));
const protocol = ref<string | null>(protocols.value[0]?.value ?? null);
const recordings = computed(() => (props.panel.recordings[protocol.value ?? ""] ?? [])
    .map((value) => ({ value, label: value })));
const recording = ref<string | null>(recordings.value[0]?.value ?? null);
const runId = ref<string | null>(null);
const run = computed(() => props.panel.runs.find((run) => run.id === runId.value) ?? props.panel.runs[0]);
const say = (key: string, fields: Record<string, number> = {}) => fillText(props.texts[key], fields);
const earlierRuns = computed(() => props.panel.runs.map((run, index) => ({
    value: run.id,
    label: say(index === 0 ? "runNewest" : "runOption", { run: props.panel.runs.length - index }),
})));
const runNumber = computed(() => props.panel.runs.length - props.panel.runs.findIndex((entry) => entry.id === run.value?.id));
const passes = computed(() => run.value?.results.filter((result) => result.matches).length ?? 0);
const fails = computed(() => (run.value?.results.length ?? 0) - passes.value);
const isRunning = computed(() => !!run.value && !run.value.isCancelled && run.value.results.length < run.value.stepCount);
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
        onRefused: (reason) => (notice.value = reason ?? say("testStartFailed")),
        onUncertain: () => (notice.value = say("noAnswer")),
        onFinish: () => (isSubmitting.value = false),
    }, ["tests"]);
}

function cancel(address: string): void {
    keyedPost(address, {}, crypto.randomUUID(), {
        onRefused: (reason) => (notice.value = reason ?? say("testCancelFailed")),
        onUncertain: () => (notice.value = say("noAnswer")),
    }, ["tests"]);
}

function receiptStatus(admitted: boolean, response: boolean | null): string {
    if (!admitted) return say("testRefused");
    if (response === null) return say("testNoResponse");
    return response ? say("passed") : say("failed");
}

</script>

<template>
    <section class="flex min-h-full flex-col">
        <header class="space-y-2 border-b border-line px-4 pb-3">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="mr-auto text-body font-semibold">{{ run ? say("testTitle", { run: runNumber }) : texts.testEmpty }}</h2>
                <span v-if="run" class="text-small text-tone-good">{{ say("passedCount", { count: passes }) }}</span>
                <span v-if="fails" class="text-small text-danger">{{ say("failedCount", { count: fails }) }}</span>
                <Select v-if="run" :model-value="run.id" :options="earlierRuns" :aria-label="texts.testRun"
                    @update:model-value="runId = $event" />
            </div>
            <p v-if="run" class="text-small text-text-3">
                {{ say("testDetail", { version: run.workingVersion }) }} · {{ run.scenario.protocol }} · {{ run.author }}
            </p>
            <div class="flex flex-wrap gap-2">
                <Select v-model="protocol" :options="protocols" :placeholder="texts.testProtocol" :aria-label="texts.testProtocol" />
                <Select v-model="recording" :options="recordings" :placeholder="texts.testRecording" :aria-label="texts.testRecording" />
                <Button variant="primary" :disabled="!canRun || recording === null" :pending="isSubmitting" @click="runSelected">
                    {{ form.sendLabel }}
                </Button>
            </div>
            <StatusBanner v-if="notice" :title="notice" tone="danger" />
        </header>
        <template v-if="run">
            <div v-if="isRunning" class="flex items-center justify-between gap-2 border-b border-line px-4 py-2">
                <p role="status">{{ texts.testRunning }}</p>
                <Button size="sm" variant="bordered" @click="cancel(run.cancelAddress)">{{ texts.cancel }}</Button>
            </div>
            <p v-if="run.isCancelled" class="px-4 py-2" role="status">{{ texts.testCancelled }}</p>
            <ol class="flex-1 divide-y divide-line">
                <li v-for="result in run.results" :key="result.ordinal" class="flex items-start gap-2 px-4 py-3"
                    :class="{ 'bg-danger/8': !result.matches }">
                    <Icon :name="result.matches ? 'tick' : 'close'" :size="14" class="mt-0.5 shrink-0"
                        :class="result.matches ? 'text-tone-good' : 'text-danger'" />
                    <div class="min-w-0 flex-1 space-y-0.5 text-small">
                        <p>
                            <code class="mr-1.5 font-semibold text-tone-warn">{{ result.trigger }}</code>
                            {{ result.matches ? texts.passed : texts.failed }}
                        </p>
                        <p><span class="text-text-3">{{ texts.testGot }}</span> {{ result.commands.join(", ") }} · {{ result.exitCode }}</p>
                        <p v-if="run.scenario.steps[result.ordinal - 1]">
                            <span class="text-text-3">{{ texts.testExpected }}</span>
                            {{ run.scenario.steps[result.ordinal - 1].expectedCommands.join(", ") }} ·
                            {{ run.scenario.steps[result.ordinal - 1].expectedExit }}
                        </p>
                        <ul v-if="result.receipts.length" class="text-text-3" :aria-label="texts.testCaptured">
                            <li v-for="(receipt, index) in result.receipts" :key="index">
                                {{ receipt.command }} · {{ receiptStatus(receipt.isAdmitted, receipt.response) }}
                            </li>
                        </ul>
                        <pre v-if="result.stdout || result.stderr" class="whitespace-pre-wrap">{{ result.stdout }}{{ result.stderr }}</pre>
                    </div>
                    <Button v-if="result.line !== null && run.source === source" size="sm" variant="bordered" @click="emit('selectLine', result.line)">
                        {{ say("line", { line: result.line }) }}
                    </Button>
                </li>
            </ol>
            <pre v-if="run.source !== source" class="border-t border-line p-4 font-mono text-small whitespace-pre-wrap">{{ run.source }}</pre>
            <footer class="flex items-center gap-2 border-t border-line px-4 py-2.5 text-small text-text-3">
                <p class="flex-1">{{ texts.testFooter }}</p>
                <Button v-if="!isRunning" size="sm" variant="bordered" :disabled="!canRun" :pending="isSubmitting"
                    @click="runTest(run.scenario)">{{ texts.runAgain }}</Button>
            </footer>
        </template>
    </section>
</template>
