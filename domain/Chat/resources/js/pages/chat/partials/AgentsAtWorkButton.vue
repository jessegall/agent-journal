<script setup lang="ts">
import Button from "@library/Button";
import Dot from "@library/Dot";
import { load, chatSubagents } from "@library/loaders";
import type { SubagentData, SubagentsData } from "@generated/types/chat";
import { computed, ref, watch } from "vue";
import { agentStates } from "../../../sessionLooks";

/**
 * The chat bar's way to the agents the chosen agent dispatched, with a working dot while one of them works; hidden
 * while it dispatched none.
 */
const props = defineProps<{ agentId: string }>();
const emit = defineEmits<{ open: [] }>();

const branch = ref<SubagentsData | null>(null);
const isOneWorking = computed(() => branch.value?.children.some(isWorking) === true);

function isWorking(child: SubagentData): boolean {
    return agentStates[child.status.sessionState] === "working";
}

watch(
    () => props.agentId,
    (agentId) => {
        branch.value = null;
        load(chatSubagents, { agentId }).then((answer) => {
            if (answer.status === "ok") branch.value = answer.value;
        });
    },
    { immediate: true },
);
</script>

<template>
    <template v-if="branch && branch.children.length > 0">
        <Button variant="ghost" size="sm" data-agents-at-work-button @click="emit('open')">
            <template v-if="isOneWorking"><Dot state="working" /></template>
            Agents at work · {{ branch.children.length }}
        </Button>
    </template>
</template>
