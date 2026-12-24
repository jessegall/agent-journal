<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { computed, onUnmounted, ref, watch } from "vue";
import { runTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { isAgentWorking } from "@domain/chat/exports/shownAgentBar";
import type { ChatShowPage } from "@generated/types/chat";
import type { CurrentTaskData, CurrentTaskLineData } from "@generated/types/tasks";

/**
 * What the agents of the chat work on now, one small line each above the list: who, the task, and how long it has been
 * at it, each in a column as wide as its longest. It stays calm: a faint band while the agent works, plain while it rests.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    task: CurrentTaskData;
}>();

/** How long the agent rests before the band shows it, so it does not blink between two turns. */
const REST = 3000;

// ----------[ State ]----------

const page = usePage<Pick<ChatShowPage, "agentBar" | "agentStop">>();
const isWorking = computed(() => isAgentWorking(page.props.agentBar, page.props.agentStop));
const isAlive = ref(isWorking.value);

let timer: number | undefined;

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const lines = computed<CurrentTaskLineData[]>(() => [props.task, ...props.task.others]);

const verb = computed(() => translate(`tasks.frontend.panel.current_task.${isAlive.value ? "working_on" : "last_on"}`));

// ----------[ Watchers ]----------

watch(isWorking, (works) => {
    window.clearTimeout(timer);

    if (works) isAlive.value = true;
    else timer = window.setTimeout(() => (isAlive.value = false), REST);
});

// ----------[ Lifecycle ]----------

onUnmounted(() => window.clearTimeout(timer));

// ----------[ Methods ]----------

function workedFor(line: CurrentTaskLineData): string | null {
    if (line.startedAt === null) return null;

    return runTime(Math.max(0, now.value.getTime() - new Date(line.startedAt).getTime()), false);
}
</script>

<template>
    <ul
        class="@container grid flex-none grid-cols-[auto_fit-content(40%)_auto_minmax(0,1fr)_auto] gap-x-2 py-1 transition-colors duration-180 motion-reduce:transition-none"
        :class="isAlive ? 'current-task-alive' : 'border-b border-border'"
        :aria-label="verb"
        data-current-task
        :data-alive="isAlive || undefined"
    >
        <template v-for="line in lines" :key="line.key">
            <li class="col-span-full grid grid-cols-subgrid">
                <Link
                    :href="line.href"
                    preserve-scroll
                    preserve-state
                    class="col-span-full grid min-h-7 grid-cols-subgrid items-center px-3 text-small text-text-2 outline-none hover:bg-text/4 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:min-h-11"
                    :title="line.title"
                    data-current-task-line
                >
                    <span
                        class="relative size-1.5 rounded-full"
                        :class="isAlive ? 'bg-tone-work' : 'bg-text-4'"
                        aria-hidden="true"
                    >
                        <template v-if="isAlive">
                            <span
                                class="absolute inset-0 rounded-full bg-tone-work motion-safe:animate-ping motion-reduce:hidden"
                            />
                        </template>
                    </span>
                    <span class="truncate font-medium text-text" data-current-task-agent>
                        {{ line.agentName }}
                    </span>
                    <span class="text-text-4 tabular-nums">#{{ line.number }}</span>
                    <span class="truncate" data-current-task-title>{{ line.title }}</span>
                    <template v-if="workedFor(line)">
                        <span class="text-right text-text-3 tabular-nums" data-current-task-started>
                            {{ workedFor(line) }}
                        </span>
                    </template>
                </Link>
            </li>
        </template>
    </ul>
</template>

<style scoped>
.current-task-alive {
    border-bottom: 1px solid color-mix(in srgb, var(--tone-work) 18%, var(--line));
    background: color-mix(in srgb, var(--tone-work) 4%, var(--bg));
}

:global([data-theme="dark"] .current-task-alive) {
    background: color-mix(in srgb, var(--tone-work) 7%, var(--bg));
}
</style>
