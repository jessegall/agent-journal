<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import { translate } from "@shared/translate";
import type { ChatEntryData, SubagentStateData } from "@generated/types/chat";
import SubagentHead from "./SubagentHead.vue";
import SubagentMark from "./SubagentMark.vue";
import SubagentStateLine from "./SubagentStateLine.vue";
import { titleBeside } from "./subagentTitle";

/**
 * Several jobs given right after each other, or many reports in a row, as one box with a line each. A job says how its
 * subagent is doing now, a report its first words; each line opens the subagent.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: ChatEntryData[];
    states: SubagentStateData[];
}>();

// ----------[ Computed ]----------

const areJobs = computed(() => props.entries[0].subagentMessage!.type === "job");

const several = computed(() =>
    translate(`chat.frontend.list.subagent.${areJobs.value ? "agents" : "reports"}`, { count: props.entries.length }),
);

const spokenName = computed(() =>
    areJobs.value
        ? translate("chat.frontend.list.subagent.several_jobs", { count: props.entries.length })
        : several.value,
);

// ----------[ Methods ]----------

function stateOf(entry: ChatEntryData): SubagentStateData | null {
    return props.states.find((state) => state.agentId === entry.subagentMessage!.agentId) ?? null;
}

function lineOf(entry: ChatEntryData): string | null {
    const { name, title } = entry.subagentMessage!;

    return areJobs.value ? titleBeside(name, title) : entry.text;
}
</script>

<template>
    <article
        class="subagent-box relative ml-4.5 w-[calc(100%-18px)] max-w-120 rounded-card border border-border-2 bg-bg pt-[9px] text-text-2 @min-[520px]:ml-6 @min-[520px]:w-[calc(100%-24px)]"
        :class="areJobs ? 'subagent-box-job' : 'subagent-box-report'"
        :aria-label="spokenName"
        data-subagent-list
    >
        <SubagentHead class="px-3" :entry="entries[0]" :several="several" />
        <ul class="mt-1.5">
            <li v-for="entry in entries" :key="entry.id" class="border-t border-line">
                <Link
                    :href="entry.href!"
                    preserve-scroll
                    preserve-state
                    class="flex min-h-9 items-center gap-2 px-3 py-1 text-field hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:min-h-11"
                    :class="{ 'rounded-b-card': entry === entries.at(-1) }"
                    data-subagent-row
                >
                    <SubagentMark />
                    <span
                        class="min-w-0 truncate font-medium text-text"
                        :class="lineOf(entry) ? 'max-w-1/2 flex-none' : 'flex-1'"
                    >
                        {{ entry.subagentMessage!.name }}
                    </span>
                    <span v-if="lineOf(entry)" class="min-w-0 flex-1 truncate">{{ lineOf(entry) }}</span>
                    <SubagentStateLine v-if="areJobs" class="max-w-[45%] flex-none" :state="stateOf(entry)" />
                </Link>
            </li>
        </ul>
    </article>
</template>
