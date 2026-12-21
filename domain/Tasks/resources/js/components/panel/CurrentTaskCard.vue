<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { computed, onUnmounted, ref, watch } from "vue";
import { messageTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import type { ChatShowPage } from "@generated/types/chat";
import type { CurrentTaskData } from "@generated/types/tasks";

/**
 * The task the agent of the chat works on now, as a card above the list that opens it: alive while the agent works, and
 * still while it does not. The tasks of its subagents stand in it on a line each.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    task: CurrentTaskData;
}>();

/** How long the agent rests before the card shows it, so it does not blink between two turns. */
const REST = 3000;

// ----------[ State ]----------

const page = usePage<Partial<Pick<ChatShowPage, "agentBar">>>();
const isWorking = computed(() => page.props.agentBar?.isWorking === true);
const isAlive = ref(isWorking.value);

let timer: number | undefined;

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const heading = computed(() => {
    if (page.props.agentBar?.isOffline) return translate("tasks.frontend.panel.current_task.offline");

    return translate(`tasks.frontend.panel.current_task.${isAlive.value ? "current" : "last"}`);
});

const started = computed(() =>
    props.task.startedAt === null
        ? null
        : translate("tasks.frontend.panel.current_task.started", {
              time: messageTime(props.task.startedAt, now.value),
          }),
);

// ----------[ Watchers ]----------

watch(isWorking, (works) => {
    window.clearTimeout(timer);

    if (works) isAlive.value = true;
    else timer = window.setTimeout(() => (isAlive.value = false), REST);
});

// ----------[ Lifecycle ]----------

onUnmounted(() => window.clearTimeout(timer));
</script>

<template>
    <section
        class="mx-2 mt-2 mb-2.5 flex-none overflow-hidden rounded-card border transition-colors duration-180 motion-reduce:transition-none"
        :class="isAlive ? 'current-task-alive' : 'border-border bg-bg'"
        :aria-label="heading"
        data-current-task
        :data-alive="isAlive || undefined"
    >
        <Link
            :href="task.href"
            preserve-scroll
            preserve-state
            class="block py-2.25 pr-2.25 pl-1.75 outline-none hover:bg-text/4 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
        >
            <span class="flex items-center gap-2.5 text-small text-text-3">
                <span class="w-8 flex-none" aria-hidden="true" />
                <span class="min-w-0 flex-1 truncate" aria-live="polite">{{ heading }}</span>
                <template v-if="started">
                    <span class="flex-none tabular-nums" data-current-task-started>{{ started }}</span>
                </template>
            </span>
            <Transition
                mode="out-in"
                enter-active-class="transition-opacity duration-180 motion-reduce:transition-none"
                enter-from-class="opacity-0"
            >
                <span :key="task.key" class="mt-1 flex items-start gap-2.5">
                    <span class="grid h-[1.4em] w-8 flex-none place-items-center text-[13.5px]" aria-hidden="true">
                        <span class="relative size-1.75 rounded-full" :class="isAlive ? 'bg-tone-work' : 'bg-text-4'">
                            <template v-if="isAlive">
                                <span
                                    class="absolute inset-0 rounded-full bg-tone-work motion-safe:animate-ping motion-reduce:hidden"
                                />
                            </template>
                        </span>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span
                            class="flex min-w-0 items-baseline gap-2.5 text-[13.5px] leading-[1.4] font-semibold text-text"
                            :title="task.title"
                            data-current-task-title
                        >
                            <span class="max-w-1/2 flex-none truncate" data-current-task-agent>
                                {{ task.agentName }}
                            </span>
                            <span class="min-w-0 flex-1 truncate">
                                <span class="mr-1 font-normal text-text-4 tabular-nums">#{{ task.number }}</span>
                                {{ task.title }}
                            </span>
                        </span>
                        <template v-if="task.logText">
                            <span
                                class="mt-0.5 line-clamp-2 min-h-[3em] text-small leading-[1.5] [overflow-wrap:anywhere] text-text-2"
                                data-current-task-log
                            >
                                <template v-if="task.logAt">
                                    <time class="mr-1.5 text-text-3 tabular-nums" :datetime="task.logAt">
                                        {{ messageTime(task.logAt, now) }}
                                    </time>
                                </template>
                                {{ task.logText }}
                            </span>
                        </template>
                    </span>
                </span>
            </Transition>
        </Link>
        <template v-if="task.others.length > 0">
            <ul class="-mt-1 pb-1">
                <li v-for="other in task.others" :key="other.key">
                    <Link
                        :href="other.href"
                        preserve-scroll
                        preserve-state
                        class="flex min-h-7 items-center gap-2.5 py-0.5 pr-2.25 pl-1.75 text-small text-text-2 outline-none hover:bg-text/4 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:min-h-11"
                        data-current-task-other
                    >
                        <span class="grid w-8 flex-none place-items-center" aria-hidden="true">
                            <span class="size-1.75 rounded-full bg-tone-work" />
                        </span>
                        <span class="max-w-1/2 flex-none truncate font-medium">{{ other.agentName }}</span>
                        <span class="min-w-0 flex-1 truncate">
                            <span class="mr-1 text-text-4 tabular-nums">#{{ other.number }}</span>
                            {{ other.title }}
                        </span>
                    </Link>
                </li>
            </ul>
        </template>
    </section>
</template>

<style scoped>
.current-task-alive {
    border-color: color-mix(in srgb, var(--tone-work) 18%, var(--line));
    background: color-mix(in srgb, var(--tone-work) 4%, var(--bg));
}

:global([data-theme="dark"] .current-task-alive) {
    background: color-mix(in srgb, var(--tone-work) 7%, var(--bg));
}
</style>
