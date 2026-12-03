<script setup lang="ts">
import { provideHostProp } from "@library/hostProp";
import { computed, ref } from "vue";
import ListPageLayout from "@library/ListPageLayout";
import type { ListPageItem, ListPageSearch, PageActionSet, PageFilter } from "@library/listPageConfig";
import { creationDialogAction, type CreationDialogHandle } from "@library/guidedCreation";
import CreationDialog from "@library/CreationDialog";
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

const STATES = [
    { value: "open", label: "Open" },
    { value: "done", label: "Done" },
    { value: "", label: "All" },
] as const;

/** The states the list shows, as filters: choosing one reads the list again from its first page. */
const filters_ = computed<PageFilter[]>(() =>
    STATES.map((state) => ({
        label: state.label,
        isCurrent: (props.filters.state ?? "") === state.value,
        run: () => visit({ state: state.value, page: null }),
    })),
);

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

type TaskRow = NonNullable<TasksPage["tasks"]>["rows"][number];

const dialog = ref<CreationDialogHandle | null>(null);
const actions: PageActionSet = {
    primary: creationDialogAction(
        "New task",
        dialog,
        props.canDraft ? { plain: "Write it yourself", guided: "Plan it with an agent" } : undefined,
    ),
};

const search = computed<ListPageSearch>(() => ({
    label: "Search tasks",
    words: props.filters.q ?? "",
    run: (words) => visit({ q: words, page: null }),
}));

function rowOf(row: TaskRow): ListPageItem {
    const focus = row.focusedBy ? ` · In focus of ${row.focusedBy}` : "";

    return {
        key: String(row.number),
        label: `Task ${row.number} · ${row.title}`,
        subline: `${row.project ?? "Global"} · ${TASK_STATUS[row.status].label}${focus}`,
        href: taskRoute.url(row.number, { query: queryOf(props.filters) }),
        icon: "todos",
    };
}
</script>

<template>
    <ListPageLayout
        title="Tasks"
        :items="tasks.rows"
        :row-of="rowOf"
        :selected-key="reader?.task.number"
        :list-href="list.url({ query: queryOf(filters) })"
        :is-reader-shown="Boolean(reader)"
        :actions="actions"
        :search="search"
        :filters="filters_"
        :pager="{ page: tasks.page, lastPage: tasks.lastPage }"
        :empty="{
            icon: 'todos',
            title: 'No tasks yet',
            text: 'A task is one piece of work an agent takes on, from start until it is tested.',
        }"
        :start="{ icon: 'todos', title: 'Tasks', text: 'A task is one piece of work, for you or an agent. Choose one to read it.' }"
        data-tasks
    >
        <template v-if="reader" #reader><TaskReader :key="reader.task.number" :view="reader" /></template>
    </ListPageLayout>
    <CreationDialog
        ref="dialog"
        title="New task"
        send-label="Create task"
        confirmation="Task created"
        :url="createTask.url()"
        :fields="FIELDS"
        :noun="canDraft ? 'task' : undefined"
        guided-way="Plan it with an agent"
    />
</template>
