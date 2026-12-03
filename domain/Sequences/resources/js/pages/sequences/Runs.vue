<script setup lang="ts">
import { computed } from "vue";
import ListPageLayout from "@library/ListPageLayout";
import ListPageRow from "@library/ListPageRow";
import type { ListPageItem, PageFilter, PageView } from "@library/listPageConfig";
import StateBadge from "@library/StateBadge";
import { useListQuery } from "@library/useListQuery";
import { index, run as runRoute, runs as runsRoute } from "@generated/routes/sequences";
import type { SequenceRunRow, SequenceRunsPage } from "@generated/types/sequences";
import NumberedStep from "@library/NumberedStep";
import StepList from "@library/StepList";

/**
 * The sequence runs: a page of the chosen actor's runs beside the run asked for, or that run alone for a caller who
 * reads only its own runs.
 */
const props = defineProps<{ list: SequenceRunsPage["list"]; run: SequenceRunsPage["run"] }>();
const { visit } = useListQuery();

const views: PageView[] = [
    { label: "Sequences", href: index.url(), isCurrent: false },
    { label: "Runs", href: runsRoute.url(), isCurrent: true },
];

/** Whose runs the list shows, one chip a person, when there is more than one to choose from. */
const filters = computed<PageFilter[]>(() => {
    const followers = props.list?.followers ?? [];
    if (followers.length < 2) return [];

    return followers.map((follower) => ({
        label: follower.name,
        isCurrent: follower.actor === props.list?.follower,
        run: () => visit({ actor: follower.actor, page: null }),
    }));
});

function rowOf(row: SequenceRunRow): ListPageItem {
    return {
        key: row.id,
        label: `Run ${row.number}`,
        subline: row.name,
        href: runHref(row, props.list?.follower ?? null, props.list?.page ?? 1),
    };
}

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
    <ListPageLayout
        title="Runs"
        :items="list?.runs ?? []"
        :row-of="rowOf"
        :selected-key="run?.id"
        :list-href="runsRoute.url({ query: { actor: list?.follower ?? undefined, page: list?.page } })"
        :is-reader-shown="Boolean(run)"
        :views="views"
        :filters="filters"
        :pager="list ? { page: list.page, lastPage: list.lastPage } : null"
        :empty="{ icon: 'sequence', title: 'No sequence runs', text: 'No sequence run for this actor yet.' }"
        :start="{
            icon: 'sequence',
            title: 'Runs',
            text: 'Each run is one agent following a sequence. Choose one to see where it stands.',
        }"
        data-runs
    >
        <template #item="{ item, row, selected }">
            <ListPageRow :item="row" :selected="selected">
                <template #trail>
                    <template v-if="item.status === 'running'">
                        <span class="rounded bg-chip px-1.5 text-small">{{ stepLine(item) }}</span>
                    </template>
                    <template v-else><StateBadge :label="stateWord(item)" /></template>
                </template>
            </ListPageRow>
        </template>
        <template v-if="run" #reader>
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
        </template>
    </ListPageLayout>
</template>
