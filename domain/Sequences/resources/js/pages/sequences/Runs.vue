<script setup lang="ts">
import { Link, setLayoutProps } from "@inertiajs/vue3";
import ChipButton from "@library/ChipButton";
import EmptyState from "@library/EmptyState";
import ReaderStart from "@library/ReaderStart";
import ListPager from "@library/ListPager";
import ListReaderLayout from "@library/ListReaderLayout";
import ListRow from "@library/ListRow";
import PageHeader from "@library/PageHeader";
import StateBadge from "@library/StateBadge";
import { useListQuery } from "@library/useListQuery";
import { run as runRoute, runs as runsRoute } from "@generated/routes/sequences";
import type { SequenceRunRow, SequenceRunsPage } from "@generated/types/sequences";
import SequenceViews from "./partials/SequenceViews.vue";
import NumberedStep from "@library/NumberedStep";
import StepList from "@library/StepList";

/**
 * The sequence runs: a page of the chosen actor's runs beside the run asked for, or that run alone for a caller who
 * reads only its own runs.
 */
defineProps<{ list: SequenceRunsPage["list"]; run: SequenceRunsPage["run"] }>();
const { visit } = useListQuery();

setLayoutProps({ title: "Runs" });

function stateWord(row: SequenceRunRow): string {
    return row.status.charAt(0).toUpperCase() + row.status.slice(1);
}

function markOf(row: SequenceRunRow, position: number): string {
    if (row.status !== "running") return row.status === "finished" ? "Done" : "Not done";
    if (position === row.currentStep) return "Current";

    return position < row.currentStep ? "Done" : "Waiting";
}

function stepLine(row: SequenceRunRow): string {
    return `step ${row.currentStep} of ${row.steps.length} · ${row.steps[row.currentStep - 1]}`;
}

function runHref(row: SequenceRunRow, follower: string | null, page: number): string {
    return runRoute.url(row.number, { query: { actor: follower ?? undefined, page } });
}
</script>

<template>
    <ListReaderLayout
        :narrow-shows="run ? 'reader' : 'list'"
        :back="{
            href: runsRoute.url({ query: { actor: list?.follower ?? undefined, page: list?.page } }),
            label: 'Runs',
        }"
    >
        <template #top>
            <PageHeader title="Runs" :count="list?.total" />
            <SequenceViews current="runs" />
            <template v-if="list && list.followers.length > 1">
                <div class="flex flex-wrap gap-2 px-4 pb-2" data-run-followers>
                    <template v-for="follower in list.followers" :key="follower.actor">
                        <ChipButton
                            shape="pill"
                            :pressed="follower.actor === list.follower"
                            @click="visit({ actor: follower.actor, page: null })"
                        >
                            {{ follower.name }}
                        </ChipButton>
                    </template>
                </div>
            </template>
        </template>
        <template #list>
            <template v-if="list === null || list === undefined || list.runs.length === 0">
                <EmptyState title="No sequence runs for this actor." />
            </template>
            <template v-else>
                <ul role="list" data-runs>
                    <template v-for="row in list.runs" :key="row.id">
                        <li>
                            <Link :href="runHref(row, list.follower, list.page)" class="block" preserve-scroll>
                                <ListRow variant="two" opens :selected="row.id === run?.id">
                                    <template #title>Run {{ row.number }}</template>
                                    <template #subline>{{ row.name }}</template>
                                    <template #trail>
                                        <template v-if="row.status === 'running'">
                                            <span class="rounded bg-chip px-1.5 text-small">{{ stepLine(row) }}</span>
                                        </template>
                                        <template v-else><StateBadge :label="stateWord(row)" /></template>
                                    </template>
                                </ListRow>
                            </Link>
                        </li>
                    </template>
                </ul>
                <ListPager :page="list.page" :last-page="list.lastPage" />
            </template>
        </template>
        <template #reader>
            <template v-if="run">
                <article class="space-y-3 p-4" data-run-reader>
                    <p class="font-mono text-small text-text-3">sequence run {{ run.number }}</p>
                    <h2 class="text-title font-semibold">{{ run.name }}</h2>
                    <p class="text-text-2">State: {{ stateWord(run) }}</p>
                    <StepList data-run-steps>
                        <template v-for="(title, index) in run.steps" :key="index">
                            <NumberedStep
                                :number="index + 1"
                                class="items-center"
                                :aria-current="markOf(run, index + 1) === 'Current' ? 'step' : undefined"
                            >
                                <span class="flex-1">{{ title }}</span>
                                <span class="text-small text-text-3">{{ markOf(run, index + 1) }}</span>
                            </NumberedStep>
                        </template>
                    </StepList>
                </article>
            </template>
            <template v-else>
                <ReaderStart icon="sequence" title="Runs" text="Each run is one agent following a sequence. Choose one to see where it stands." />
            </template>
        </template>
    </ListReaderLayout>
</template>
