<script setup lang="ts">
import { provideHostProp } from "@library/hostProp";
import { Link, setLayoutProps } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@library/Button";
import Chip from "@library/Chip";
import CreationDialog from "@library/CreationDialog";
import EmptyState from "@library/EmptyState";
import ReaderStart from "@library/ReaderStart";
import ListPager from "@library/ListPager";
import ListReaderLayout from "@library/ListReaderLayout";
import ListRow from "@library/ListRow";
import ListSearch from "@library/ListSearch";
import PageHeader from "@library/PageHeader";
import StateBadge from "@library/StateBadge";
import Tab from "@library/Tab";
import Tabs from "@library/Tabs";
import { useListQuery } from "@library/useListQuery";
import { provideRecordQuery } from "@library/useRecordQuery";
import { createTask, list, task as taskRoute } from "@generated/routes/tasks";
import type { TaskFiltersData, TasksPage } from "@generated/types/tasks";
import TaskReader from "./partials/TaskReader.vue";
import { TASK_STATUS } from "./partials/taskStatus";

/**
 * The tasks a page at a time, by search, state and holder; a task opens in the reader beside the list, on its own
 * address.
 */
const props = defineProps<{
    filters: TasksPage["filters"];
    tasks: NonNullable<TasksPage["tasks"]>;
    canDraft: TasksPage["canDraft"];
    reader: TasksPage["reader"];
}>();
const { visit } = useListQuery();
provideRecordQuery(["reader"]);
// The reader is what a form drawn in it changes, such as a task's waits: it reloads after one sends.
provideHostProp("reader");

setLayoutProps({ title: "Tasks" });

const STATES = [
    { value: "open", label: "Open" },
    { value: "done", label: "Done" },
    { value: "", label: "All" },
] as const;

/** The state the list shows, as a tab: choosing one reads the list again from its first page. */
const shownState = computed({
    get: () => props.filters.state ?? "",
    set: (state: string) => visit({ state, page: null }),
});

const FIELDS = [
    { name: "title", label: "Title" },
    { name: "brief", label: "Done when", multiline: true },
] as const;

function queryOf(filters: TaskFiltersData): Record<string, string | number> {
    const query: Record<string, string | number> = {};
    if (filters.state) query.state = filters.state;
    if (filters.q) query.q = filters.q;
    if (filters.page > 1) query.page = filters.page;
    if (filters.holder !== "any") query.holder = filters.holder;

    return query;
}

const isFiltered = () => props.filters.state !== undefined || (props.filters.q !== null && props.filters.q !== "");
</script>

<template>
    <ListReaderLayout
        :narrow-shows="reader ? 'reader' : 'list'"
        :back="reader ? { href: list.url({ query: queryOf(filters) }), label: 'Tasks' } : undefined"
    >
        <template #top>
            <PageHeader title="Tasks" :count="tasks.total">
                <template #actions>
                    <ListSearch
                        label="Search tasks"
                        :words="filters.q ?? ''"
                        @search="(words) => visit({ q: words, page: null })"
                    />
                    <CreationDialog
                        label="New task"
                        title="New task"
                        send-label="Create task"
                        confirmation="Task created"
                        :url="createTask.url()"
                        :fields="FIELDS"
                        :noun="canDraft ? 'task' : undefined"
                        guided-way="Plan it with an agent"
                    />
                </template>
            </PageHeader>
        </template>
        <template #list>
            <Tabs v-model="shownState" label="Show tasks" variant="filters" data-task-states>
                <template #tabs>
                    <template v-for="state in STATES" :key="state.value">
                        <Tab :value="state.value" :label="state.label" />
                    </template>
                </template>
            </Tabs>
            <template v-if="tasks.rows.length === 0 && isFiltered()">
                <EmptyState title="No task matches these filters.">
                    <Button size="small" @click="visit({ state: null, q: null, page: null })">Show all tasks</Button>
                </EmptyState>
            </template>
            <template v-else-if="tasks.rows.length === 0">
                <EmptyState
                    title="No tasks yet"
                    text="A task is one piece of work an agent takes on, from start until it is tested."
                    icon="todos"
                />
            </template>
            <template v-else>
                <ul role="list" data-tasks>
                    <template v-for="row in tasks.rows" :key="row.id">
                        <li>
                            <Link
                                :href="taskRoute.url(row.number, { query: queryOf(filters) })"
                                class="block"
                                preserve-scroll
                            >
                                <ListRow
                                    opens
                                    :selected="String(row.number) === reader?.task.number"
                                    :data-task-row="row.number"
                                >
                                    <template #lead
                                        ><span class="text-text-3">{{ row.number }}</span></template
                                    >
                                    <template #title>{{ row.title }}</template>
                                    <template #trail>
                                        <template v-if="row.focusedBy">
                                            <StateBadge :label="`In focus of ${row.focusedBy}`" tone="quiet" />
                                        </template>
                                        <template v-if="row.project"
                                            ><Chip variant="faint">{{ row.project }}</Chip></template
                                        >
                                        <StateBadge
                                            :label="TASK_STATUS[row.status].label"
                                            :tone="TASK_STATUS[row.status].tone"
                                        />
                                    </template>
                                </ListRow>
                            </Link>
                        </li>
                    </template>
                </ul>
                <ListPager :page="tasks.page" :last-page="tasks.lastPage" />
            </template>
        </template>
        <template #reader>
            <template v-if="reader"><TaskReader :key="reader.task.number" :view="reader" /></template>
            <template v-else
                ><ReaderStart
                    icon="todos"
                    title="Tasks"
                    text="A task is one piece of work, for you or an agent. Choose one to read it."
            /></template>
        </template>
    </ListReaderLayout>
</template>
