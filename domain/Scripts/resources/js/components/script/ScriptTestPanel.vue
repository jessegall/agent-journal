<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Select from "@components/form/Select.vue";
import Icon from "@components/icon/Icon.vue";
import StatusBanner from "@components/feedback/StatusBanner.vue";
import { fillText } from "@shared/fillText";
import type { FormData } from "@shared/CoreTypes";
import { useKeyedForm } from "@shared/keyedPost";
import { computed, ref } from "vue";
import ScriptPlaySetup from "./ScriptPlaySetup.vue";
import ScriptPlaybackPanel from "./ScriptPlaybackPanel.vue";
import type { ScriptExample, ScriptScenario, ScriptTestRunData } from "@generated/types/scripts";

const props = defineProps<{
    runs?: ScriptTestRunData[];
    recordings?: Record<string, string[]>;
    hookInputs?: Record<string, Record<string, string>>;
    form: FormData;
    workingVersion: number;
    canRun: boolean;
    source: string;
    examples?: ScriptExample[];
    events: Record<string, string[]>;
    canUseExample: boolean;
    texts: Record<string, string>;
}>();
const emit = defineEmits<{ selectLine: [line: number]; useExample: [source: string] }>();
const shownRuns = computed(() => props.runs ?? []);
const runId = ref<string | null>(null);
const requestedRun = ref<string | null>(null);
const run = computed(() =>
    runId.value === null ? shownRuns.value[0] : shownRuns.value.find((run) => run.id === runId.value),
);
const say = (key: string, fields: Record<string, number> = {}) => fillText(props.texts[key], fields);
const previousRuns = computed(() =>
    shownRuns.value.map((run, index) => ({
        value: run.id,
        label: say(index === 0 ? "runNewest" : "runOption", { run: shownRuns.value.length - index }),
    })),
);
const runNumber = computed(
    () => shownRuns.value.length - shownRuns.value.findIndex((entry) => entry.id === run.value?.id),
);
const passes = computed(() => run.value?.results.filter((result) => result.matches).length ?? 0);
const fails = computed(() => (run.value?.results.length ?? 0) - passes.value);
const isRunning = computed(
    () => !!run.value && !run.value.isCancelled && run.value.results.length < run.value.stepCount,
);
const notice = ref("");
const starting = useKeyedForm();
const cancelling = useKeyedForm();
const unconfirmed = computed(() => [starting, cancelling].find((change) => change.uncertain.value !== undefined));

function runTest(scenario: ScriptScenario): void {
    if (!props.canRun || starting.form.processing || unconfirmed.value) return;

    notice.value = "";
    starting.send(
        props.form.url,
        { workingVersion: props.workingVersion, scenario },
        crypto.randomUUID(),
        {
            onAccepted: (flash) => {
                notice.value = "";
                if (typeof flash.scriptTestRun === "string") {
                    runId.value = flash.scriptTestRun;
                    requestedRun.value = flash.scriptTestRun;
                }
            },
            onRefused: (reason) => (notice.value = reason ?? say("testStartFailed")),
            onUncertain: () => (notice.value = say("noAnswer")),
        },
        ["latestTest", "testRuns"],
    );
}

function cancel(address: string): void {
    if (cancelling.form.processing || unconfirmed.value) return;

    cancelling.send(
        address,
        {},
        crypto.randomUUID(),
        {
            onAccepted: () => (notice.value = ""),
            onRefused: (reason) => (notice.value = reason ?? say("testCancelFailed")),
            onUncertain: () => (notice.value = say("noAnswer")),
        },
        ["latestTest", "testRuns"],
    );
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
                <h2 class="mr-auto text-body font-semibold">
                    {{ run ? say("testTitle", { run: runNumber }) : texts.testEmpty }}
                </h2>
                <template v-if="run">
                    <span class="text-small text-tone-good">{{ say("passedCount", { count: passes }) }}</span>
                </template>
                <template v-if="fails">
                    <span class="text-small text-danger">{{ say("failedCount", { count: fails }) }}</span>
                </template>
                <template v-if="run">
                    <Select
                        :model-value="run.id"
                        :options="previousRuns"
                        :aria-label="texts.testRun"
                        @update:model-value="runId = $event"
                    />
                </template>
            </div>
            <template v-if="run">
                <p class="text-small text-text-3">
                    {{ say("testDetail", { version: run.workingVersion }) }} · {{ run.scenario.protocol }} ·
                    {{ run.author }}
                </p>
            </template>
            <ScriptPlaySetup
                :recordings="recordings"
                :hook-inputs="hookInputs"
                :examples="examples"
                :events="events"
                :texts="texts"
                :can-run="canRun"
                :can-use-example="canUseExample"
                :pending="starting.form.processing"
                @play="runTest"
                @use-example="emit('useExample', $event)"
            />
            <template v-if="notice">
                <StatusBanner :title="unconfirmed?.form.errors.command ?? notice" tone="danger">
                    <template v-if="unconfirmed" #actions>
                        <Button variant="bordered" :pending="unconfirmed.checkingReceipt.value" @click="unconfirmed.retry">
                            Check test change
                        </Button>
                    </template>
                </StatusBanner>
            </template>
        </header>
        <template v-if="run">
            <template v-if="isRunning">
                <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-2">
                    <p role="status">{{ texts.testRunning }}</p>
                    <Button v-if="run.cancelAddress" size="sm" variant="bordered" @click="cancel(run.cancelAddress)">{{ texts.cancel }}</Button>
                </div>
            </template>
            <template v-if="run.isCancelled">
                <p class="px-4 py-2" role="status">{{ texts.testCancelled }}</p>
            </template>
            <ScriptPlaybackPanel
                :run="run"
                :texts="texts"
                :play-requested="run.id === requestedRun"
                @select-line="run.source === source && emit('selectLine', $event)"
            />
            <ol class="flex-1 divide-y divide-line">
                <template v-for="result in run.results" :key="result.ordinal">
                    <li class="flex items-start gap-2 px-4 py-3" :class="{ 'bg-danger/8': !result.matches }">
                        <Icon
                            :name="result.matches ? 'tick' : 'close'"
                            :size="14"
                            class="mt-0.5 shrink-0"
                            :class="result.matches ? 'text-tone-good' : 'text-danger'"
                        />
                        <div class="min-w-0 flex-1 space-y-0.5 text-small">
                            <p>
                                <code class="mr-1.5 font-semibold text-tone-warn">{{ result.trigger }}</code>
                                {{ result.matches ? texts.passed : texts.failed }}
                            </p>
                            <p>
                                <span class="text-text-3">{{ texts.testGot }}</span> {{ result.commands.join(", ") }} ·
                                {{ result.exitCode }}
                            </p>
                            <template v-if="run.scenario.steps[result.ordinal - 1]?.expectsOutcome">
                                <p>
                                    <span class="text-text-3">{{ texts.testExpected }}</span>
                                    {{ run.scenario.steps[result.ordinal - 1].expectedCommands.join(", ") }} ·
                                    {{ run.scenario.steps[result.ordinal - 1].expectedExit }}
                                </p>
                            </template>
                            <template v-if="result.receipts.length">
                                <ul class="text-text-3" :aria-label="texts.testCaptured">
                                    <template v-for="(receipt, index) in result.receipts" :key="index">
                                        <li>
                                            {{ receipt.command }} ·
                                            {{ receiptStatus(receipt.isAdmitted, receipt.response) }}
                                        </li>
                                    </template>
                                </ul>
                            </template>
                            <template v-if="result.stdout || result.stderr">
                                <pre class="whitespace-pre-wrap">{{ result.stdout }}{{ result.stderr }}</pre>
                            </template>
                        </div>
                        <template v-if="result.line !== null && run.source === source">
                            <Button size="sm" variant="bordered" @click="emit('selectLine', result.line)">
                                {{ say("line", { line: result.line }) }}
                            </Button>
                        </template>
                    </li>
                </template>
            </ol>
            <template v-if="run.source !== source">
                <pre class="border-t border-line p-4 font-mono text-small whitespace-pre-wrap">{{ run.source }}</pre>
            </template>
            <footer class="flex items-center gap-2 border-t border-line px-4 py-2.5 text-small text-text-3">
                <p class="flex-1">{{ texts.testFooter }}</p>
                <template v-if="!isRunning">
                    <Button
                        size="sm"
                        variant="bordered"
                        :disabled="!canRun"
                        :pending="starting.form.processing"
                        @click="runTest(run.scenario)"
                        >{{ texts.runAgain }}</Button
                    >
                </template>
            </footer>
        </template>
    </section>
</template>
