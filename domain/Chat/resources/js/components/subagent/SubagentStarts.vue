<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import type { ChatEntryData, SubagentStateData } from "@generated/types/chat";
import { useNewSubagents } from "../../composables/useNewSubagents";
import SubagentCube from "./SubagentCube.vue";
import SubagentStartWords from "./SubagentStartWords.vue";
import { inkOf } from "./subagentInk";
import { jobBelow } from "./subagentTitle";

/**
 * The subagents an agent started, each as a cube on a plate of its own beside its name, its job and how it is doing;
 * several started right after each other share one frame, with their cubes side by side above a line each. A press opens
 * the subagent beside the chat. The start itself shows once, when it comes in while the chat is open.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: ChatEntryData[];
    states: SubagentStateData[];
    arrivedIds: ReadonlySet<string>;
}>();

const CUBES_LIMIT = 6;
const MINUTE = 60_000;
const MINUTES_IN_HOUR = 60;
const STEP_MILLISECONDS = 130;

// ----------[ Composables ]----------

const now = useNow();

const newIds = useNewSubagents(
    () => props.entries.map(({ id }) => id),
    (id) => props.arrivedIds.has(id),
);

// ----------[ Computed ]----------

const starts = computed(() =>
    props.entries.map((entry) => {
        const message = entry.subagentMessage!;
        const state = props.states.find(({ agentId }) => agentId === message.agentId) ?? message.state;
        const time = timeOf(state);
        const job = jobBelow(`${message.name} ${state?.facts}`, message.title, entry.text);
        const words = [job, state?.label, time].filter(Boolean).join(". ");

        return { entry, state, job, time, mark: message.mark, spoken: `${message.name}: ${words}` };
    }),
);

const only = computed(() => (starts.value.length === 1 ? starts.value[0] : null));
const isFrameNew = computed(() => props.entries.every(({ id }) => newIds.value.has(id)));
const parent = computed(() => props.entries[0].subagentMessage!.parent);
const frameInk = computed(() => ({ "--ink": inkOf(only.value ? only.value.mark : parent.value.mark) }));

const spokenTeam = computed(() =>
    translate("chat.frontend.list.subagent.started", { name: parent.value.name, count: props.entries.length }),
);

// ----------[ Methods ]----------

function timeOf(state: SubagentStateData | null): string {
    if (!state?.workingSince) return "";

    const minutes = Math.floor((now.value.getTime() - Date.parse(state.workingSince)) / MINUTE);

    if (minutes < 1) return "";
    if (minutes < MINUTES_IN_HOUR) return translate("chat.frontend.list.subagent.minutes", { minutes });

    return translate("chat.frontend.list.subagent.hours", {
        hours: Math.floor(minutes / MINUTES_IN_HOUR),
        minutes: minutes % MINUTES_IN_HOUR,
    });
}

function waitOf(place: number): Record<string, string> {
    return { "--wait": `${place * STEP_MILLISECONDS}ms` };
}
</script>

<template>
    <Link
        v-if="only"
        :href="only.entry.href!"
        preserve-scroll
        preserve-state
        class="subagent-frame subagent-badge group/start relative flex w-full max-w-120 items-center gap-1.5 overflow-hidden rounded-[14px] border py-2.5 pr-2.5 pl-1.5 @min-[520px]:gap-2 @min-[520px]:pr-3.5 @min-[520px]:pl-2"
        :style="frameInk"
        :aria-label="only.spoken"
        :data-status="only.state?.status"
        :data-new="isFrameNew || undefined"
        data-subagent-start
    >
        <span class="subagent-sheen" aria-hidden="true" />
        <SubagentCube
            class="-my-1 w-24 flex-none @min-[520px]:w-31"
            :mark="only.mark"
            :status="only.state?.status ?? null"
            :is-new="isFrameNew"
        />
        <SubagentStartWords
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
    <section
        v-else
        class="subagent-frame w-full max-w-120 overflow-hidden rounded-[14px] border bg-bg"
        :style="frameInk"
        :aria-label="spokenTeam"
        :data-new="isFrameNew || undefined"
        data-subagent-team
    >
        <div
            v-if="starts.length <= CUBES_LIMIT"
            class="subagent-stage flex justify-center border-b border-line px-2.5 pt-2 pb-0.5"
        >
            <SubagentCube
                v-for="({ entry, mark, state }, place) in starts"
                :key="entry.id"
                class="-mx-0.75 min-w-0 flex-[0_1_124px]"
                :style="waitOf(place)"
                :mark="mark"
                :status="state?.status ?? null"
                :is-new="newIds.has(entry.id)"
            />
        </div>
        <ul class="divide-y divide-line">
            <li
                v-for="({ entry, state, job, time, spoken }, place) in starts"
                :key="entry.id"
                :style="waitOf(place)"
                :data-new="newIds.has(entry.id) || undefined"
            >
                <Link
                    :href="entry.href!"
                    preserve-scroll
                    preserve-state
                    class="flex min-h-11 items-center gap-3 px-3.5 py-2 hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                    :aria-label="spoken"
                    data-subagent-start
                    :data-status="state?.status"
                >
                    <SubagentStartWords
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
        </ul>
    </section>
</template>

<style>
.subagent-frame {
    --soft: color-mix(in srgb, var(--ink) 9%, var(--bg));

    border-color: color-mix(in srgb, var(--ink) 34%, var(--border-2));
    box-shadow:
        0 1px 2px rgb(20 22 30 / 0.05),
        0 6px 18px -8px color-mix(in srgb, var(--ink) 30%, transparent);
}

.dark .subagent-frame {
    --soft: color-mix(in srgb, var(--ink) 13%, var(--bg));
}

.subagent-badge {
    background: linear-gradient(100deg, var(--soft), var(--bg) 62%);
}

.subagent-badge:hover {
    border-color: color-mix(in srgb, var(--ink) 55%, var(--border-2));
}

.subagent-badge:focus-visible {
    outline: 2px solid var(--focus);
    outline-offset: 2px;
}

.subagent-badge[data-status="interrupted"] {
    --ink: color-mix(in srgb, var(--text) 45%, var(--bg)) !important;
}

.subagent-stage {
    background: radial-gradient(120% 130% at 50% 100%, var(--soft), var(--bg) 75%);
}

.subagent-sheen {
    position: absolute;
    inset: 0 auto 0 0;
    width: 38%;
    background: linear-gradient(100deg, transparent, color-mix(in srgb, var(--ink) 22%, transparent), transparent);
    opacity: 0;
}

.subagent-frame[data-new] {
    animation: subagent-rise 260ms var(--ease-journal) both;
}

.subagent-frame[data-new] .subagent-sheen {
    animation: subagent-sheen 900ms ease-out 520ms;
}

.subagent-badge[data-new] [data-start-words],
.subagent-frame li[data-new] {
    animation: subagent-words 260ms var(--ease-journal) calc(420ms + var(--wait, 0ms)) both;
}

@keyframes subagent-rise {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
}

@keyframes subagent-words {
    from {
        opacity: 0;
        transform: translateX(-6px);
    }
}

@keyframes subagent-sheen {
    0% {
        opacity: 0;
        transform: translateX(-100%);
    }

    25% {
        opacity: 1;
    }

    100% {
        opacity: 0;
        transform: translateX(280%);
    }
}

@media (prefers-reduced-motion: reduce) {
    .subagent-frame,
    .subagent-frame * {
        animation: none !important;
    }
}
</style>
