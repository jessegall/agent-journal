<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@library/Button";
import CreationDialog from "@library/CreationDialog";
import EmptyState from "@library/EmptyState";
import ReaderStart from "@library/ReaderStart";
import ListPager from "@library/ListPager";
import ListReaderLayout from "@library/ListReaderLayout";
import ListSearch from "@library/ListSearch";
import PageHeader from "@library/PageHeader";
import { useListQuery } from "@library/useListQuery";
import { provideHostProp } from "@library/hostProp";
import { provideRecordQuery } from "@library/useRecordQuery";
import { createPlan, list, plan as planRoute } from "@generated/routes/plans";
import type { PlanFiltersData, PlansPage } from "@generated/types/plans";
import PhaseDetail from "./partials/PhaseDetail.vue";
import PlanDetail from "./partials/PlanDetail.vue";
import PlanListRow from "./partials/PlanListRow.vue";
import PlanTaskDetail from "./partials/PlanTaskDetail.vue";

/**
 * The plans a page at a time, by search and state; a plan opens in the reader beside the list, on its own address.
 */
const props = defineProps<{
    filters: PlansPage["filters"];
    plans: NonNullable<PlansPage["plans"]>;
    canDraft: PlansPage["canDraft"];
    types: PlansPage["types"];
    reader: PlansPage["reader"];
    phase: PlansPage["phase"];
    planTask: PlansPage["planTask"];
}>();
const isOpen = () => Boolean(props.reader || props.phase || props.planTask);
// The plan the reader shows, whether it opened the plan, one of its phases or one of its tasks.
const openPlanNumber = computed(
    () => props.reader?.card.number ?? props.phase?.planNumber ?? props.planTask?.planNumber,
);
const { visit } = useListQuery();
provideRecordQuery(["reader"]);
// The reader is what a form drawn in it changes, such as starting or finishing the plan: it reloads after one sends.
provideHostProp("reader");

setLayoutProps({ title: "Plans" });

const fields = [
    { name: "title", label: "Title" },
    { name: "brief", label: "Goal" },
    { name: "type", label: "Type", options: props.types.map((type) => ({ value: type, label: type })) },
];

function queryOf(filters: PlanFiltersData): Record<string, string | number> {
    const query: Record<string, string | number> = {};
    if (filters.state) query.state = filters.state;
    if (filters.q) query.q = filters.q;
    if (filters.page > 1) query.page = filters.page;

    return query;
}

const isFiltered = () => props.filters.state !== undefined || (props.filters.q !== null && props.filters.q !== "");
</script>

<template>
    <ListReaderLayout
        :narrow-shows="isOpen() ? 'reader' : 'list'"
        :back="isOpen() ? { href: list.url({ query: queryOf(filters) }), label: 'Plans' } : undefined"
        reader-width="unrestricted"
    >
        <template #top>
            <PageHeader title="Plans" :count="plans.total">
                <template #actions>
                    <ListSearch
                        label="Search plans"
                        :words="filters.q ?? ''"
                        @search="(words) => visit({ q: words, page: null })"
                    />
                    <CreationDialog
                        label="New plan"
                        title="New plan"
                        send-label="Create plan"
                        confirmation="Plan created"
                        :url="createPlan.url()"
                        :fields="fields"
                        :noun="canDraft ? 'plan' : undefined"
                        guided-way="Plan it with an agent"
                    />
                </template>
            </PageHeader>
        </template>
        <template #list>
            <template v-if="plans.rows.length === 0 && isFiltered()">
                <EmptyState title="No plan matches these filters.">
                    <Button size="small" @click="visit({ state: null, q: null, page: null })">Show all plans</Button>
                </EmptyState>
            </template>
            <template v-else-if="plans.rows.length === 0">
                <EmptyState
                    title="No plans yet"
                    text="A plan breaks bigger work into phases and tasks that agents can pick up."
                    icon="plan"
                />
            </template>
            <template v-else>
                <ul role="list" data-plans>
                    <template v-for="row in plans.rows" :key="row.card.id">
                        <li>
                            <PlanListRow
                                :card="row.card"
                                :project="row.project"
                                :href="planRoute.url(row.card.number, { query: queryOf(filters) })"
                                :selected="row.card.number === openPlanNumber"
                            />
                        </li>
                    </template>
                </ul>
                <ListPager :page="plans.page" :last-page="plans.lastPage" />
            </template>
        </template>
        <template #reader>
            <template v-if="reader"><PlanDetail :key="reader.card.number" :view="reader" /></template>
            <template v-else-if="phase"
                ><PhaseDetail :key="`${phase.planNumber}-${phase.number}`" :phase="phase"
            /></template>
            <template v-else-if="planTask"><PlanTaskDetail :task="planTask" /></template>
            <template v-else
                ><ReaderStart
                    icon="plan"
                    title="Plans"
                    text="A plan breaks bigger work into phases and tasks. Choose one to read it."
            /></template>
        </template>
    </ListReaderLayout>
</template>
