<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import type { WorkMessageEntryData, StartedAgentStateData } from "@generated/types/chat";
import { useNewStartedAgents } from "@domain/chat/composables/useNewStartedAgents";
import StartedAgentCube from "./StartedAgentCube.vue";
import StartedAgentStartWords from "./StartedAgentStartWords.vue";
import { inkOf } from "./startedAgentInk";
import { jobBelow } from "./startedAgentTitle";

/**
 * The children an agent started, each as a cube on a plate of its own beside its name, its job and how it is doing;
 * several started right after each other share one frame, with their cubes side by side above a line each. A press opens
 * the child beside the chat. The start itself shows once, when it comes in while the chat is open.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: WorkMessageEntryData[];
    states: StartedAgentStateData[];
    arrivedIds: ReadonlySet<string>;
}>();

const CUBES_LIMIT = 6;
const MINUTE = 60_000;
const MINUTES_IN_HOUR = 60;
const STEP_MILLISECONDS = 130;

// ----------[ Composables ]----------

const now = useNow();

const newIds = useNewStartedAgents(
    () => props.entries.map(({ id }) => id),
    (id) => props.arrivedIds.has(id),
);

// ----------[ Computed ]----------

const starts = computed(() =>
    props.entries.flatMap((entry) => {
        const { message } = entry;
        const state = props.states.find(({ agentId }) => agentId === message.agentId) ?? message.state;
        if (state?.isDismissed) return [];

        const time = timeOf(state);
        const job = jobBelow(`${message.name} ${state?.facts}`, message.title, entry.text);
        const words = [job, state?.label, time].filter(Boolean).join(". ");

        return [{ entry, state, job, time, mark: message.mark, spoken: `${message.name}: ${words}` }];
    }),
);

const only = computed(() => (starts.value.length === 1 ? starts.value[0] : null));
const isFrameNew = computed(() => props.entries.every(({ id }) => newIds.value.has(id)));
const parent = computed(() => props.entries[0].message.parent);
const frameInk = computed(() => ({ "--ink": inkOf(only.value ? only.value.mark : parent.value.mark) }));

const spokenTeam = computed(() =>
    translate("chat.frontend.list.started_agent.started", { name: parent.value.name, count: starts.value.length }),
);

// ----------[ Methods ]----------

function timeOf(state: StartedAgentStateData | null): string {
    if (!state?.workingSince) return "";

    const minutes = Math.floor((now.value.getTime() - Date.parse(state.workingSince)) / MINUTE);

    if (minutes < 1) return "";
    if (minutes < MINUTES_IN_HOUR) return translate("chat.frontend.list.started_agent.minutes", { minutes });

    return translate("chat.frontend.list.started_agent.hours", {
        hours: Math.floor(minutes / MINUTES_IN_HOUR),
        minutes: minutes % MINUTES_IN_HOUR,
    });
}

function waitOf(place: number): Record<string, string> {
    return { "--wait": `${place * STEP_MILLISECONDS}ms` };
}
</script>

<template>
    <template v-if="only">
        <Link
            :href="only.entry.href"
            preserve-scroll
            preserve-state
            class="started-agent-frame started-agent-badge group/start flex w-full max-w-120 items-center gap-1.5 overflow-hidden rounded-[14px] border bg-bg py-2.5 pr-2.5 pl-1.5 @min-[520px]:gap-2 @min-[520px]:pr-3.5 @min-[520px]:pl-2"
            :style="frameInk"
            :aria-label="only.spoken"
            :data-status="only.state?.status"
            :data-context-menu="only.state?.menu.mark"
            :data-new="isFrameNew || undefined"
            data-started-agent-start
        >
            <StartedAgentCube
                class="-my-1 w-24 flex-none @min-[520px]:w-31"
                :mark="only.mark"
                :status="only.state?.status ?? null"
                :is-new="isFrameNew"
            />
            <StartedAgentStartWords
                data-start-words
                :entry="only.entry"
                :state="only.state"
                :job="only.job"
                :time="only.time"
            />
            <Icon
                name="chevron"
                :size="14"
                class="flex-none text-text-4 transition-colors duration-(--duration-hover) group-hover/start:text-text-2"
            />
        </Link>
    </template>
    <template v-else-if="starts.length">
        <section
            class="started-agent-frame w-full max-w-120 overflow-hidden rounded-[14px] border bg-bg"
            :style="frameInk"
            :aria-label="spokenTeam"
            :data-new="isFrameNew || undefined"
            data-started-agent-team
        >
            <template v-if="starts.length <= CUBES_LIMIT">
                <div class="flex justify-center border-b border-line px-2.5 pt-2 pb-0.5">
                    <template v-for="({ entry, mark, state }, place) in starts" :key="entry.id">
                        <StartedAgentCube
                            class="-mx-0.75 min-w-0 flex-[0_1_124px]"
                            :style="waitOf(place)"
                            :mark="mark"
                            :status="state?.status ?? null"
                            :is-new="newIds.has(entry.id)"
                        />
                    </template>
                </div>
            </template>
            <ul class="divide-y divide-line">
                <template v-for="({ entry, state, job, time, spoken }, place) in starts" :key="entry.id">
                    <li :style="waitOf(place)" :data-new="newIds.has(entry.id) || undefined">
                        <Link
                            :href="entry.href"
                            preserve-scroll
                            preserve-state
                            class="flex min-h-11 items-center gap-3 px-3.5 py-2 hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                            :aria-label="spoken"
                            data-started-agent-start
                            :data-status="state?.status"
                            :data-context-menu="state?.menu.mark"
                        >
                            <StartedAgentStartWords
                                data-start-words
                                is-line
                                :entry="entry"
                                :state="state"
                                :job="job"
                                :time="time"
                            />
                            <Icon name="chevron" :size="14" class="flex-none text-text-4" />
                        </Link>
                    </li>
                </template>
            </ul>
        </section>
    </template>
</template>

<style>
.started-agent-frame {
    border-color: color-mix(in srgb, var(--ink) 34%, var(--border-2));
}

.started-agent-badge:hover {
    border-color: color-mix(in srgb, var(--ink) 55%, var(--border-2));
}

.started-agent-badge:focus-visible {
    outline: 2px solid var(--focus);
    outline-offset: 2px;
}

.started-agent-badge[data-status="interrupted"] {
    --ink: color-mix(in srgb, var(--text) 45%, var(--bg)) !important;
}

.started-agent-frame[data-new] {
    animation: started-agent-rise 260ms var(--ease-journal) both;
}

.started-agent-badge[data-new] [data-start-words],
.started-agent-frame li[data-new] {
    animation: started-agent-words 260ms var(--ease-journal) calc(420ms + var(--wait, 0ms)) both;
}

@keyframes started-agent-rise {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
}

@keyframes started-agent-words {
    from {
        opacity: 0;
        transform: translateX(-6px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .started-agent-frame,
    .started-agent-frame * {
        animation: none !important;
    }
}
</style>
