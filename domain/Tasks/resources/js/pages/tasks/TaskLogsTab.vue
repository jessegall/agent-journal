<script setup lang="ts">
import HistoryEntry from "./partials/HistoryEntry.vue";
import Stack from "@components/layout/Stack.vue";
import MetaLine from "./partials/MetaLine.vue";
import RetryNotice from "@components/feedback/RetryNotice.vue";
import TaskHistorySkeleton from "./partials/TaskHistorySkeleton.vue";
import { dateTime } from "@shared/format";
import { computed, onMounted } from "vue";
import Button from "@components/button/Button.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { TaskLogsData, TaskStreamEntryData } from "@generated/types/tasks";
import TaskLogFoundLine from "./partials/TaskLogFoundLine.vue";
import { taskStateLook } from "../../taskStyles";
import { useTaskLogs } from "../../useTaskLogs";

/**
 * A task's Logs tab: its changes and its run's log lines in order, each with its time, author and run, the text as
 * written. Show older reads the page before, new entries wait behind New entries while older ones show, and a line a
 * search opened stands first or is noticed as gone.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ logs: TaskLogsData | undefined }>();
const found = computed(() => props.logs?.selected);

const { logs, open, showOlder, revealWaiting, retry } = useTaskLogs(() => props.logs);

onMounted(open);

function runText(entry: TaskStreamEntryData): string {
    return entry.runNumber === undefined ? "Run unknown" : `Run ${entry.runNumber}`;
}

function changeText(entry: TaskStreamEntryData): string {
    if (entry.fromStatus === undefined || entry.toStatus === undefined) {
        return "";
    }

    return `${taskStateLook[entry.fromStatus].label} to ${taskStateLook[entry.toStatus].label}`;
}
</script>

<template>
    <Stack>
        <p role="status" class="sr-only">
            {{ logs.waiting.length > 0 ? `${logs.waiting.length} new log entries` : "" }}
        </p>
        <template v-if="props.logs?.isSelectedGone === true">
            <p role="status" class="text-small text-text-3">That log line is no longer available.</p>
        </template>
        <template v-if="found !== undefined">
            <TaskLogFoundLine :run="runText(found)" :entry="found" />
        </template>
        <SwitchCase :value="logs.status">
            <template #restricted>
                <p class="text-body text-text-3">You can't read this task's logs.</p>
            </template>
            <template #failed>
                <RetryNotice>
                    {{
                        logs.entries.length > 0
                            ? "Showing the entries read before the connection was lost."
                            : "The logs could not be read."
                    }}
                    <template #action>
                        <Button size="small" variant="bordered" @click="retry">Retry</Button>
                    </template>
                </RetryNotice>
            </template>
        </SwitchCase>
        <template v-if="logs.status === 'loading' && logs.entries.length === 0">
            <TaskHistorySkeleton label="Loading the logs" />
        </template>
        <template v-else-if="logs.status === 'shown' && logs.entries.length === 0">
            <p class="text-body text-text-3">No log entries yet</p>
        </template>
        <template v-if="logs.entries.length > 0">
            <template v-if="logs.olderBefore !== undefined">
                <div>
                    <Button size="small" variant="bordered" :pending="logs.status === 'loading'" @click="showOlder"
                        >Show older</Button
                    >
                </div>
            </template>
            <template v-else>
                <p class="text-small text-text-4">Start of the history</p>
            </template>
            <ol class="flex flex-col gap-2" aria-label="Log entries">
                <template v-for="entry in logs.entries" :key="entry.id">
                    <HistoryEntry>
                        <MetaLine>
                            <time :datetime="entry.at">{{ dateTime(entry.at) }}</time>
                            <span>{{ entry.actorType }} {{ entry.actorId }}</span>
                            <span class="tabular-nums">{{ runText(entry) }}</span>
                        </MetaLine>
                        <template v-if="entry.type === 'change'">
                            <span class="text-small font-medium text-text-2">{{ changeText(entry) }}</span>
                        </template>
                        <template v-if="entry.text !== undefined">
                            <p
                                class="text-body whitespace-pre-wrap text-text-2 [overflow-wrap:anywhere]"
                                v-text="entry.text"
                            />
                        </template>
                    </HistoryEntry>
                </template>
            </ol>
        </template>
        <template v-if="logs.waiting.length > 0">
            <div>
                <Button size="small" variant="bordered" @click="revealWaiting"
                    >New entries ({{ logs.waiting.length }})</Button
                >
            </div>
        </template>
    </Stack>
</template>
