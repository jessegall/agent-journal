<script setup lang="ts">
import { computed } from "vue";
import InnerLink from "@components/button/InnerLink.vue";
import Chip from "@components/display/Chip.vue";
import type { TalkEntryData, StartedAgentStateData } from "@generated/types/chat";

/**
 * What stands beside the cube of a child: its name, where it runs, what it runs on, its job, and what it does now or
 * how it ended.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entry: TalkEntryData;
    state: StartedAgentStateData | null;
    job: string | null;
    time: string;
    isLine?: boolean;
}>();

const DOTS: Partial<Record<StartedAgentStateData["status"], string>> = {
    running: "bg-tone-work",
    finished: "bg-tone-good",
};

// ----------[ Computed ]----------

const message = computed(() => props.entry.message);
</script>

<template>
    <span class="grid min-w-0 flex-1 text-small leading-[1.45] text-text-3" :class="isLine ? 'gap-px' : 'gap-0.5'">
        <span class="flex min-w-0 items-center gap-2">
            <b
                class="min-w-0 font-semibold [overflow-wrap:anywhere] text-text"
                :class="isLine ? 'truncate text-body' : 'line-clamp-2 text-card leading-snug'"
            >
                {{ message.name }}
            </b>
            <template v-if="message.badge">
                <Chip class="ml-auto flex-none" variant="inverse" :title="message.badge.hint" data-item-badge>
                    {{ message.badge.label }}
                </Chip>
            </template>
        </span>
        <template v-if="state">
            <span
                class="[overflow-wrap:anywhere]"
                :class="isLine ? 'truncate' : 'line-clamp-2'"
                data-started-agent-facts
            >
                {{ state.facts }}
            </span>
        </template>
        <template v-if="job">
            <span
                class="text-body [overflow-wrap:anywhere] text-text-2"
                :class="isLine ? 'line-clamp-1' : 'line-clamp-2'"
                data-started-agent-job
            >
                {{ job }}
            </span>
        </template>
        <template v-if="state">
            <span class="mt-0.5 flex min-w-0 items-baseline gap-1.5" data-started-agent-state>
                <i class="size-1.5 flex-none self-center rounded-full" :class="DOTS[state.status] ?? 'bg-text-4'" />
                <span class="min-w-0" :class="{ truncate: state.status === 'running' }">
                    <template v-if="state.labelHref">
                        <InnerLink :href="state.labelHref">{{ state.label }}</InnerLink>
                    </template>
                    <template v-else>{{ state.label }}</template>
                </span>
                <template v-if="time">
                    <span class="ml-auto flex-none pl-2 tabular-nums">{{ time }}</span>
                </template>
            </span>
        </template>
    </span>
</template>
