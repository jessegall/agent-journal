<script setup lang="ts">
import { computed, ref } from "vue";
import ListPageLayout from "@library/ListPageLayout";
import type { ListPageItem, ListPageSearch, PageActionSet } from "@library/listPageConfig";
import { creationDialogAction, type CreationDialogHandle } from "@library/guidedCreation";
import CreationDialog from "@library/CreationDialog";
import { useListQuery } from "@library/useListQuery";
import { provideHostProp } from "@library/hostProp";
import { provideRecordQuery } from "@library/useRecordQuery";
import { createPlan, list, plan as planRoute } from "@generated/routes/plans";
import type { PlanFiltersData, PlansPage } from "@generated/types/plans";
import PhaseDetail from "./partials/PhaseDetail.vue";
import PlanDetail from "./partials/PlanDetail.vue";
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

type PlanRow = NonNullable<PlansPage["plans"]>["rows"][number];

const dialog = ref<CreationDialogHandle | null>(null);
const actions: PageActionSet = {
    primary: creationDialogAction(
        "New plan",
        dialog,
        props.canDraft ? { plain: "Write it yourself", guided: "Plan it with an agent" } : undefined,
    ),
};

const search = computed<ListPageSearch>(() => ({
    label: "Search plans",
    words: props.filters.q ?? "",
    run: (words) => visit({ q: words, page: null }),
}));

/** Where a plan stands, in words: cancelled, no tasks, or how many of its tasks are finished. */
function progressOf(row: PlanRow): string {
    if (row.card.status === "cancelled") return "Cancelled";
    if (row.card.totalTasks === 0) return "No tasks";

    return `${row.card.finishedTasks} of ${row.card.totalTasks} tasks done`;
}

function rowOf(row: PlanRow): ListPageItem {
    return {
        key: String(row.card.number),
        label: `Plan ${row.card.number} · ${row.card.title}`,
        subline: `${row.project ?? "Global"} · ${progressOf(row)}`,
        href: planRoute.url(row.card.number, { query: queryOf(props.filters) }),
        icon: "plan",
    };
}
</script>

<template>
    <ListPageLayout
        title="Plans"
        :items="plans.rows"
        :row-of="rowOf"
        :selected-key="openPlanNumber === undefined ? null : String(openPlanNumber)"
        :list-href="list.url({ query: queryOf(filters) })"
        :is-reader-shown="isOpen()"
        :actions="actions"
        :search="search"
        :pager="{ page: plans.page, lastPage: plans.lastPage }"
        :empty="{
            icon: 'plan',
            title: 'No plans yet',
            text: 'A plan breaks bigger work into phases and tasks that agents can pick up.',
        }"
        :start="{ icon: 'plan', title: 'Plans', text: 'A plan breaks bigger work into phases and tasks. Choose one to read it.' }"
        data-plans
    >
        <template v-if="reader" #reader><PlanDetail :key="reader.card.number" :view="reader" /></template>
        <template v-else-if="phase" #reader>
            <PhaseDetail :key="`${phase.planNumber}-${phase.number}`" :phase="phase" />
        </template>
        <template v-else-if="planTask" #reader><PlanTaskDetail :task="planTask" /></template>
    </ListPageLayout>
    <CreationDialog
        ref="dialog"
        title="New plan"
        send-label="Create plan"
        confirmation="Plan created"
        :url="createPlan.url()"
        :fields="fields"
        :noun="canDraft ? 'plan' : undefined"
        guided-way="Plan it with an agent"
    />
</template>
