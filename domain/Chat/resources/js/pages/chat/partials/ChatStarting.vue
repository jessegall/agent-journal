<script setup lang="ts">
import Button from "@library/Button";
import Avatar from "@library/Avatar";
import Dot from "@library/Dot";
import Icon from "@library/Icon";
import { computed, ref } from "vue";
import type { AgentLogLineData, AgentOptionData } from "@generated/types/chat";
import AgentLogLines from "./AgentLogLines.vue";
import AgentSessionActions from "./AgentSessionActions.vue";
import WorkingLabel from "./WorkingLabel.vue";

const props = defineProps<{ agent: AgentOptionData; lines: AgentLogLineData[] }>();
const emit = defineEmits<{ open: [lineId: string] }>();

const openStep = ref<number>();
const state = computed(() => props.agent.status.sessionState);
const failed = computed(() => state.value === "failed" || state.value === "refused");
const steps = computed(() => [
    { label: "Preparing", lines: props.lines.filter((line) => line.type === "start-asked") },
    {
        label: "Starting the agent",
        lines: props.lines.filter((line) => line.type !== "start-asked" && !line.type.startsWith("turn-")),
    },
    { label: "Ready", lines: props.lines.filter((line) => line.type.startsWith("turn-")) },
]);
const current = computed(() => {
    if (state.value === "verifying") {
        return 2;
    }

    return steps.value[0].lines.length > 0 || failed.value ? 1 : 0;
});

function toggle(index: number): void {
    openStep.value = openStep.value === index ? undefined : index;
}
</script>

<template>
    <section
        class="chat-scroll flex min-h-0 flex-1 flex-col items-center overflow-y-auto pt-[clamp(40px,22vh,200px)] pb-6"
        aria-label="Starting the chat"
        data-chat-starting
    >
        <Avatar
            :participant="{ kind: 'agent', driver: agent.sessionDriver ?? '' }"
            size="lg"
            :state="failed ? 'failed' : 'working'"
        />
        <h3 class="mt-3 mb-3 text-title font-medium text-text">Starting {{ agent.name }}</h3>
        <ol class="flex flex-col items-start gap-2">
            <li v-for="(step, index) in steps" :key="step.label">
                <Button
                    variant="bare"
                    class="group relative flex items-center gap-2.5 rounded-control text-small"
                    :class="index === current ? 'text-text' : 'text-text-4'"
                    :disabled="index > current"
                    :aria-current="index === current ? 'step' : undefined"
                    :aria-expanded="index <= current ? openStep === index : undefined"
                    @click="toggle(index)"
                >
                    <span class="flex w-3.5 shrink-0 items-center justify-center" aria-hidden="true">
                        <Icon v-if="index < current" name="tick" :size="12" />
                        <Dot v-else :tone="index === current && !failed ? 'brand' : 'hollow'" />
                    </span>
                    <span class="chat-starting-label relative inline-flex items-center">
                        <WorkingLabel :active="index === current && !failed">{{ step.label }}</WorkingLabel>
                        <Icon
                            v-if="index <= current"
                            name="caret"
                            :size="10"
                            class="absolute left-full ml-1.5 text-text-4 opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100"
                            :class="{ 'rotate-180 opacity-100': openStep === index }"
                        />
                    </span>
                </Button>
                <div v-if="openStep === index" class="chat-starting-lines pt-1 pl-6">
                    <AgentLogLines
                        v-if="step.lines.length > 0"
                        :lines="step.lines"
                        :failed="failed"
                        @open="emit('open', $event)"
                    />
                    <p v-else class="text-meta text-text-4">Working on it</p>
                </div>
            </li>
        </ol>
        <p v-if="failed" class="mt-3 text-small text-danger" role="alert">
            {{ agent.status.reason || agent.status.label }}
        </p>
        <AgentSessionActions class="mt-2" :agent="agent" />
    </section>
</template>
