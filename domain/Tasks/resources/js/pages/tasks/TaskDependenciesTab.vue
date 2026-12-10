<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import RetryNotice from "@components/feedback/RetryNotice.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import { dateTime } from "@shared/format";
import { Link } from "@inertiajs/vue3";
import { useRememberedReference } from "@shared/scopedHistoryKey";
import { computed, nextTick, onMounted, ref, useTemplateRef, watch, watchEffect } from "vue";
import Button from "@components/button/Button.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { useRecordQuery } from "@shared/useRecordQuery";
import { task as taskRoute } from "@generated/routes/tasks";
import type { TaskDependencyActionsData, TaskDependencyItemData, TaskDependenciesData, TaskHeaderData } from "@generated/types/tasks";
import TaskDependencyDialog from "./partials/TaskDependencyDialog.vue";
import { taskStateLook } from "../../taskStyles";
import HintText from "@components/Text/HintText.vue";

/**
 * A task's waits both ways: Waits for and Holds up, each line naming the other task, its state and whether the wait is
 * met, with a link. Removed and hidden tasks and skipped waits say so; Add prerequisite, Remove and Skip appear only
 * when the domain allows them, each in a dialog.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{
    task: TaskHeaderData;
    dependencies?: TaskDependenciesData;
    waitActions: TaskDependencyActionsData;
    historyKey: string;
}>();
const followed = useRememberedReference({ task: "" }, props.historyKey);
const actions = computed(() => props.waitActions);

const dialog = ref<{ change: "add" | "remove" | "skip"; prerequisite: string | undefined } | null>(null);

const reload = useRecordQuery();
const list = useTemplateRef<HTMLElement>("list");
const status = ref<"loading" | "shown" | "failed">(props.dependencies === undefined ? "loading" : "shown");
const shown = ref<TaskDependenciesData | undefined>(props.dependencies);

watch(
    () => props.dependencies,
    (waits) => {
        if (waits !== undefined) {
            shown.value = waits;
            status.value = "shown";
        }
    },
);

function request(): void {
    status.value = "loading";
    reload(
        {},
        {
            only: ["dependencies"],
            onNetworkError: () => {
                status.value = "failed";

                return false;
            },
            onHttpException: () => {
                status.value = "failed";

                return false;
            },
        },
    );
}

onMounted(() => {
    if (shown.value === undefined) {
        request();
    }
});

// A followed link takes the focus once the waits show it, and the memory is cleared only when it did.
watchEffect(async () => {
    const target = followed.value.task;
    const dependencies = shown.value;

    if (!target || !dependencies) return;

    if (![...dependencies.waitsFor, ...dependencies.holdsUp].some((item) => item.number === target)) {
        followed.value.task = "";

        return;
    }

    await nextTick();

    if (followed.value.task !== target || shown.value !== dependencies) return;

    const link = list.value?.querySelector<HTMLAnchorElement>(`a[data-task-number="${CSS.escape(target)}"]`);
    link?.focus();

    if (link && document.activeElement === link) followed.value.task = "";
});

function stateText(item: TaskDependencyItemData): string {
    return item.status === undefined ? "" : taskStateLook[item.status].label;
}

function metText(item: TaskDependencyItemData): string {
    if (item.skippedAt !== undefined) {
        const when = dateTime(item.skippedAt);

        return `Skipped by ${item.skippedBy} on ${when}: ${item.skipReason}`;
    }

    return item.isSatisfied ? "Met" : "Outstanding";
}

function spoken(direction: "waitsFor" | "holdsUp", item: TaskDependencyItemData): string {
    const others = {
        task: `task ${item.number}`,
        removed: "a removed task",
        hidden: "a task you cannot see",
    } as Record<string, string>;
    const other = others[item.type];

    return direction === "waitsFor"
        ? `Task ${props.task.number} waits for ${other}`
        : `${other.charAt(0).toUpperCase()}${other.slice(1)} waits for task ${props.task.number}`;
}
</script>

<template>
    <div ref="list" class="flex flex-col gap-3">
        <template v-if="status === 'failed'">
            <RetryNotice>
                The waits could not be read.
                <template #action>
                    <Button size="small" variant="bordered" @click="request">Retry</Button>
                </template>
            </RetryNotice>
        </template>
        <template v-if="actions?.reason !== undefined">
            <HintText>{{ actions.reason }}</HintText>
        </template>
        <template v-if="actions?.canEdit">
            <div>
                <Button size="small" variant="bordered" @click="dialog = { change: 'add', prerequisite: undefined }"
                    >Add prerequisite</Button
                >
            </div>
        </template>
        <template v-if="shown !== undefined || status === 'loading'">
            <template v-for="direction in ['waitsFor', 'holdsUp'] as const" :key="direction">
                <TitledSection :title="direction === 'waitsFor' ? 'Waits for' : 'Holds up'" :level="3" compact :aria-label="direction === 'waitsFor' ? 'Waits for' : 'Holds up'">
                    <SkeletonLines v-if="shown === undefined" bare height="item" :count="2" label="Loading the waits" />
                    <template v-else-if="shown[direction].length === 0">
                        <HintText>None</HintText>
                    </template>
                    <ul v-if="shown !== undefined" class="flex flex-col gap-1">
                        <template
                            v-for="(item, index) in shown[direction]"
                            :key="`${item.type}-${item.number ?? index}`"
                        >
                            <li
                                class="flex flex-wrap items-center gap-x-2 text-small"
                                :aria-label="spoken(direction, item)"
                            >
                                <SwitchCase :value="item.type">
                                    <template #task>
                                        <Link
                                            :href="taskRoute.url({ task: item.number ?? '' })"
                                            :data-task-number="item.number"
                                            class="text-text underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-text [overflow-wrap:anywhere]"
                                            @click="followed.task = item.number ?? ''"
                                            >Task {{ item.number }} · {{ item.title }}</Link
                                        >
                                        <span class="text-text-3">{{ stateText(item) }}</span>
                                    </template>
                                    <template #removed>
                                        <span class="text-text-2">Removed task</span>
                                    </template>
                                    <template #default>
                                        <span class="text-text-2">A prerequisite you cannot see</span>
                                    </template>
                                </SwitchCase>
                                <span class="text-text-2">{{ metText(item) }}</span>
                                <template v-if="direction === 'waitsFor' && item.number !== undefined">
                                    <template v-if="actions?.canEdit">
                                        <Button
                                            size="small"
                                            @click="dialog = { change: 'remove', prerequisite: item.number }"
                                            >Remove</Button
                                        >
                                    </template>
                                    <template v-if="actions?.canSkip && !item.isSatisfied">
                                        <Button
                                            size="small"
                                            @click="dialog = { change: 'skip', prerequisite: item.number }"
                                            >Skip</Button
                                        >
                                    </template>
                                </template>
                            </li>
                        </template>
                    </ul>
                </TitledSection>
            </template>
        </template>
        <template v-if="dialog !== null">
            <TaskDependencyDialog
                :change="dialog.change"
                :number="task.number"
                :prerequisite="dialog.prerequisite"
                :choices="actions?.choices ?? []"
                @close="dialog = null"
            />
        </template>
    </div>
</template>
