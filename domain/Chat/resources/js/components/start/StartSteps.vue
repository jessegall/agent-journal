<script setup lang="ts">
import { useNow } from "@vueuse/core";
import { ref, watch } from "vue";
import StepMark from "@components/feedback/StepMark.vue";
import { translate } from "@shared/translate";
import type { StartStepStatus } from "@generated/types/agents";
import type { AgentStartStepData } from "@generated/types/chat";

/**
 * The steps of an agent's start under each other, the one that runs with how many minutes it runs already.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    steps: AgentStartStepData[];
}>();

const LOOKS: Record<StartStepStatus, string> = {
    waiting: "text-text-3",
    running: "font-medium text-text",
    done: "text-text-2",
    failed: "font-medium text-danger",
};

// ----------[ State ]----------

const readAt = ref(Date.now());

// ----------[ Composables ]----------

const now = useNow({ interval: 1000 });

// ----------[ Watchers ]----------

watch(
    () => props.steps,
    () => (readAt.value = Date.now()),
);

// ----------[ Methods ]----------

function timeOf(step: AgentStartStepData): string {
    if (step.secondsRunning === null) return "";

    const passed = Math.max(0, now.value.getTime() - readAt.value) / 1000;
    const minutes = Math.floor((step.secondsRunning + passed) / 60);

    return minutes > 0 ? translate("agents.frontend.starts.minutes", { minutes }) : (step.duration ?? "");
}

function spokenOf(step: AgentStartStepData): string {
    return `${step.label}: ${translate(`agents.frontend.starts.status.${step.status}`)}`;
}
</script>

<template>
    <ol class="grid min-w-0 text-body" data-start-steps>
        <template v-for="step in steps" :key="step.key">
            <li
                class="flex min-h-7.5 min-w-0 items-center gap-2 transition-colors duration-(--duration-pop)"
                :class="LOOKS[step.status]"
                :aria-label="spokenOf(step)"
                :data-start-step="step.key"
                :data-status="step.status"
            >
                <StepMark :status="step.status" />
                <span class="min-w-0 py-1 wrap-anywhere">{{ step.label }}</span>
                <span class="ml-auto flex-none text-small font-normal text-text-3 tabular-nums">
                    {{ timeOf(step) }}
                </span>
            </li>
        </template>
    </ol>
</template>
