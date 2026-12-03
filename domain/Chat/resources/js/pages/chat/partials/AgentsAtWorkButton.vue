<script setup lang="ts">
import Button from "@library/Button";
import Dot from "@library/Dot";
import { load, chatSubagents } from "@library/loaders";
import type { SubagentData, SubagentsData } from "@generated/types/chat";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { agentStates } from "../../../sessionLooks";

/**
 * The chat bar's way to the agents the chosen agent dispatched, with a working dot while one of them works; hidden
 * while it dispatched none, and read again while shown so a new child appears.
 */
const props = defineProps<{ agentId: string }>();
const emit = defineEmits<{ open: [] }>();

// A loader answer is no page prop, so usePoll cannot reread it: a child dispatched after the chat opened shows within this.
const REREAD_MILLISECONDS = 5_000;

const branch = ref<SubagentsData | null>(null);
const isOneWorking = computed(() => branch.value?.children.some(isWorking) === true);

function isWorking(child: SubagentData): boolean {
    return agentStates[child.status.sessionState] === "working";
}

function read(): void {
    load(chatSubagents, { agentId: props.agentId }).then((answer) => {
        if (answer.status === "ok") branch.value = answer.value;
    });
}

function readAgain(): void {
    if (!document.hidden) read();
}

watch(
    () => props.agentId,
    () => {
        branch.value = null;
        read();
    },
    { immediate: true },
);
const timer = window.setInterval(readAgain, REREAD_MILLISECONDS);
onBeforeUnmount(() => window.clearInterval(timer));
</script>

<template>
    <template v-if="branch && branch.children.length > 0">
        <Button variant="ghost" size="sm" data-agents-at-work-button @click="emit('open')">
            <template v-if="isOneWorking"><Dot state="working" /></template>
            Agents at work · {{ branch.children.length }}
        </Button>
    </template>
</template>
