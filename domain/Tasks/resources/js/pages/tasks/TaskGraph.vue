<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, nextTick, ref, useTemplateRef } from "vue";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import TextLink from "@components/Text/TextLink.vue";
import Toggle from "@components/form/Toggle.vue";
import { useRecordProps } from "@shared/useRecordQuery";
import type { TaskGraph } from "@generated/types/tasks";
import Toast from "@components/feedback/Toast.vue";
import { overlayTarget } from "@shared/overlayLayer";
import TaskGraphCanvas from "./partials/TaskGraphCanvas.vue";
import { bottlenecksOf, chainOf, diffOf, longestChainOf, maxConcurrencyOf } from "../../taskGraph";
import { taskStateLook } from "../../taskStyles";
import HintText from "@components/Text/HintText.vue";
import ReceiptRecovery from "@components/form/ReceiptRecovery.vue";
import { useKeyedForm } from "@shared/keyedPost";

/**
 * A plan's tasks as a graph with an inspector: selecting a node lights its whole chain, Show bottlenecks marks the most
 * waited-for tasks, and a suggestion draws Now beside Suggested with its changed waits. A plan host passes the graph's
 * own addresses; a graph without them keeps the chosen task to itself.
 */
const props = defineProps<TaskGraph & { graphAddress?: string; nodeAddress?: (id: string) => string }>();

const recordProps = useRecordProps();
const selectedId = ref<string | null>(props.selectedId ?? null);
const showsBottlenecks = ref(false);
const root = useTemplateRef<HTMLElement>("root");
const step = ref<"plain" | "asking" | "failed" | "comparing" | "conflict" | "applying" | "failedApply" | "uncertain">(
    props.suggestion === undefined ? "plain" : "comparing",
);
const isApplied = ref(false);
const applying = useKeyedForm();

const lit = computed(() => (selectedId.value === null ? new Set<string>() : chainOf(selectedId.value, props.edges)));
const bottlenecks = computed(() =>
    showsBottlenecks.value ? bottlenecksOf(props.nodes, props.edges) : new Set<string>(),
);
const selected = computed(() => props.nodes.find((node) => node.id === selectedId.value));
const hasWaits = computed(() => props.edges.length > 0);
const canSuggest = computed(() => props.destinations?.suggest !== undefined);
const canApply = computed(() => props.destinations?.apply !== undefined && props.suggestion?.baseVersion !== undefined);
const isComparing = computed(
    () => props.suggestion !== undefined && ["comparing", "conflict", "applying", "failedApply", "uncertain"].includes(step.value),
);
const diff = computed(() => diffOf(props.edges, props.suggestion?.edges ?? []));
const figures = computed(() => ({
    now: {
        chain: longestChainOf(props.nodes, props.edges),
        concurrency: maxConcurrencyOf(props.nodes, props.edges),
    },
    suggested: {
        chain: longestChainOf(props.nodes, props.suggestion?.edges ?? []),
        concurrency: maxConcurrencyOf(props.nodes, props.suggestion?.edges ?? []),
    },
}));

/**
 * One graph's figures as the comparison names them under its heading.
 */
function figuresLine(figure: { chain: number; concurrency: number }): string {
    return `Longest chain ${figure.chain}, most at once ${figure.concurrency}`;
}
const waitsFor = computed(() =>
    props.edges
        .filter((edge) => edge.dependentId === selectedId.value)
        .map((edge) => props.nodes.find((node) => node.id === edge.prerequisiteId))
        .filter((node) => node !== undefined),
);
const holdsUp = computed(() =>
    props.edges
        .filter((edge) => edge.prerequisiteId === selectedId.value)
        .map((edge) => props.nodes.find((node) => node.id === edge.dependentId))
        .filter((node) => node !== undefined),
);

/**
 * Chooses a task in the graph; on a plan's page the address names it, so coming back to the graph chooses it again.
 */
function select(id: string): void {
    selectedId.value = id;

    if (props.nodeAddress !== undefined) {
        router.replace({ url: props.nodeAddress(id), preserveState: true, preserveScroll: true });
    }
}

async function clear(): Promise<void> {
    const id = selectedId.value;
    selectedId.value = null;

    if (id === null) {
        return;
    }

    if (props.graphAddress !== undefined) {
        router.replace({ url: props.graphAddress, preserveState: true, preserveScroll: true });
    }

    await nextTick();
    root.value?.querySelector<HTMLElement>(`[data-node="${id}"]`)?.focus();
}

function suggest(): void {
    const address = props.destinations?.suggest;

    if (address === undefined) {
        return;
    }

    step.value = "asking";
    router.post(
        address,
        { planId: props.planId, version: props.version },
        {
            only: recordProps,
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => (step.value = "comparing"),
            onError: () => (step.value = "failed"),
            onNetworkError: () => {
                step.value = "failed";

                return false;
            },
            onHttpException: () => {
                step.value = "failed";

                return false;
            },
        },
    );
}

/**
 * Applies the suggestion once under its own key: a changed graph is the conflict, a lost reply waits for Check result,
 * and the suggestion stays shown until its version is accepted.
 */
function apply(): void {
    const address = props.destinations?.apply;

    if (address === undefined || props.suggestion === undefined || applying.busy.value) {
        return;
    }

    step.value = "applying";
    applying.send(address, { planId: props.planId, baseVersion: props.suggestion.baseVersion }, {
        onAccepted: () => {
            step.value = "plain";
            isApplied.value = true;
        },
        onRefused: (_reason, _field, code) => {
            step.value = code === "task-graph-changed" ? "conflict" : "failedApply";
        },
        onConflict: () => {
            step.value = "conflict";
        },
        onUncertain: () => {
            step.value = "uncertain";
        },
    }, recordProps);
}


function recompute(): void {
    router.reload({
        only: recordProps,
        onSuccess: suggest,
    });
}

function undo(): void {
    const address = props.destinations?.undo;

    if (address !== undefined) {
        router.post(
            address,
            { planId: props.planId, version: props.version },
            { only: recordProps, preserveScroll: true },
        );
    }
}
</script>

<template>
    <section ref="root" class="flex flex-col gap-3" aria-label="Task graph" @keydown.escape="clear">
        <template v-if="nodes.length === 0">
            <EmptyState
                title="This plan has no tasks"
                text="Add a task to the plan to see how its tasks wait for each other."
            />
        </template>
        <template v-else>
            <div class="flex flex-wrap items-center gap-3 text-small text-text-2">
                <label class="flex items-center gap-2">
                    <Toggle v-model="showsBottlenecks" label="Show bottlenecks" :disabled="!hasWaits" />
                    Show bottlenecks
                </label>
                <template v-if="!hasWaits">
                    <span role="status">No task waits for another yet.</span>
                </template>
                <template v-if="step === 'plain' || step === 'failed'">
                    <span class="flex items-center gap-2">
                        <Button
                            variant="bordered"
                            size="small"
                            :disabled="!canSuggest"
                            aria-describedby="graph-suggest-reason"
                            @click="suggest"
                            >Suggest</Button
                        >
                        <template v-if="!canSuggest">
                            <span id="graph-suggest-reason" class="text-text-3"
                                >You may not change the waits of this plan.</span
                            >
                        </template>
                    </span>
                </template>
                <template v-if="step === 'asking'">
                    <span role="status" aria-live="polite">Finding a better order. Your current order won’t change yet.</span>
                </template>
                <template v-if="step === 'failed'">
                    <span role="alert" class="flex items-center gap-2">
                        The suggestion could not be made.
                        <Button variant="bordered" size="small" @click="suggest">Retry</Button>
                    </span>
                </template>
            </div>
            <template v-if="isComparing && suggestion !== undefined">
                <div class="flex flex-col gap-3 @2xl:flex-row" data-compare>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <h3 class="text-text">Now</h3>
                        <HintText>
                            {{ figuresLine(figures.now) }}
                        </HintText>
                        <TaskGraphCanvas
                            label="Now"
                            :nodes="nodes"
                            :edges="edges"
                            :lit="lit"
                            :selected-id="selectedId"
                            :bottlenecks="bottlenecks"
                            @select="select"
                        />
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <h3 class="text-text">Suggested</h3>
                        <HintText>
                            {{ figuresLine(figures.suggested) }}
                        </HintText>
                        <TaskGraphCanvas
                            label="Suggested"
                            :nodes="nodes"
                            :edges="suggestion.edges"
                            :lit="lit"
                            :selected-id="selectedId"
                            :bottlenecks="new Set<string>()"
                            :added="diff.added"
                            :removed="diff.removed"
                            @select="select"
                        />
                    </div>
                </div>
                <template v-if="step === 'conflict'">
                    <p role="alert" class="flex flex-wrap items-center gap-2 text-text">
                        Waits changed since this suggestion was made. The comparison is kept.
                        <Button variant="bordered" size="small" @click="recompute">Refresh suggestion</Button>
                    </p>
                </template>
                <template v-if="step === 'failedApply'">
                    <p role="alert" class="text-text">The suggestion could not be applied. Nothing changed.</p>
                </template>
                <template v-if="step === 'uncertain'">
                    <p role="alert" class="text-text">The journal did not confirm the apply. Check its result before applying again.</p>
                </template>
                <div
                    class="sticky bottom-0 flex flex-wrap items-center gap-2 border-t border-line bg-bg py-2"
                    data-action-bar
                >
                    <template v-if="canApply">
                        <Button variant="primary" :pending="step === 'applying'" :disabled="applying.busy.value" @click="apply">
                            Apply
                        </Button>
                        <ReceiptRecovery :action="applying" />
                    </template>
                    <Button variant="ghost" @click="step = 'plain'">Discard</Button>
                </div>
            </template>
            <template v-else>
                <div class="flex min-h-0 flex-col gap-3 @2xl:flex-row">
                    <TaskGraphCanvas
                        label="Task graph"
                        :nodes="nodes"
                        :edges="edges"
                        :lit="lit"
                        :selected-id="selectedId"
                        :bottlenecks="bottlenecks"
                        @select="select"
                    />
                    <template v-if="selected !== undefined">
                        <aside
                            aria-label="Selected task"
                            class="flex w-full shrink-0 flex-col gap-3 overflow-y-auto rounded-card border border-line p-3 @2xl:w-72"
                        >
                            <h3 class="text-text">Task {{ selected.number }}: {{ selected.title }}</h3>
                            <FactList>
                                <FactItem term="State">
                                    <StateBadge v-bind="taskStateLook[selected.status]" outlined />
                                </FactItem>
                                <FactItem term="Waits for">
                                    <template v-if="waitsFor.length === 0">nothing</template>
                                    <template v-for="(other, index) in waitsFor" :key="other.id">
                                        <template v-if="index > 0">, </template>
                                        <TextLink :href="other.address">{{
                                            other.number
                                        }}</TextLink>
                                    </template>
                                </FactItem>
                                <FactItem term="Holds up">
                                    <template v-if="holdsUp.length === 0">nothing</template>
                                    <template v-for="(other, index) in holdsUp" :key="other.id">
                                        <template v-if="index > 0">, </template>
                                        <TextLink :href="other.address">{{
                                            other.number
                                        }}</TextLink>
                                    </template>
                                </FactItem>
                            </FactList>
                            <div class="flex flex-wrap items-center gap-2">
                                <Button variant="bordered" :href="selected.address"
                                    >Open task</Button
                                >
                                <Button variant="ghost" @click="clear">Close</Button>
                            </div>
                            <template v-if="!selected.canEditWaits">
                                <span class="flex flex-col gap-1">
                                    <Button variant="bordered" disabled aria-describedby="graph-change-reason"
                                        >Change waits</Button
                                    >
                                    <span id="graph-change-reason" class="text-small text-text-3">{{
                                        selected.reason
                                    }}</span>
                                </span>
                            </template>
                        </aside>
                    </template>
                </div>
            </template>
        </template>
        <template v-if="isApplied">
            <Teleport :to="overlayTarget()">
                <div class="pointer-events-none fixed inset-0 z-(--z-toast)">
                    <Toast
                        class="pointer-events-auto"
                        text="The suggested waits are applied"
                        :undo="destinations?.undo !== undefined"
                        @undo="undo"
                        @close="isApplied = false"
                    />
                </div>
            </Teleport>
        </template>
    </section>
</template>
