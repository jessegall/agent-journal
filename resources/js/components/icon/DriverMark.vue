<script setup lang="ts">
import { computed } from "vue";
import { type AgentState, agentStateWords } from "@components/display/agentState";
import Spinner from "@components/feedback/Spinner.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import IconCornerMark from "@components/icon/IconCornerMark.vue";
import type { DriverMarkData } from "@generated/types/core";

/**
 * The mark of an agent's driver, named by the driver's label and its agent's state: in colour while the agent works,
 * grey while it does not, faint while it is offline, with a mark on its corner when it waits for you or failed, and a
 * spinner in its place while it starts. It is 11 px in a small avatar, 12 px in a tab and 16 px in a list.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        mark: DriverMarkData | null;
        size?: 11 | 12 | 16;
        state?: AgentState;
    }>(),
    {
        size: 16,
        state: undefined,
    },
);

const COLOURS: Partial<Record<AgentState, string>> = {
    idle: "text-text-3 grayscale",
    waiting: "text-text-3 grayscale",
    failed: "text-text-3 grayscale",
    offline: "text-text-4 opacity-55 grayscale",
};

// ----------[ Computed ]----------

const driverName = computed(() => props.mark?.label ?? "");
const label = computed(() => (props.state === undefined ? driverName.value : agentStateWords[props.state]));
const title = computed(() => (props.state === undefined ? driverName.value : `${driverName.value} · ${label.value}`));
const hasFailed = computed(() => props.state === "failed");
</script>

<template>
    <span
        class="relative inline-flex text-text"
        :title="title"
        role="img"
        :aria-label="label"
        :data-agent-state="state"
    >
        <template v-if="state === 'starting'">
            <Spinner />
        </template>
        <template v-else>
            <span class="inline-flex" :class="state && COLOURS[state]">
                <DriverIcon :mark="mark" :size="size === 16 ? 16 : 12" />
            </span>
        </template>
        <template v-if="hasFailed || state === 'waiting'">
            <IconCornerMark :has-failed="hasFailed" />
        </template>
    </span>
</template>
